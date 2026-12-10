<?php

namespace App\Modules\Ratings\Services;

use App\Modules\Delivery\Contracts\DeliveredBy;
use App\Modules\Delivery\Contracts\DriverRatings;
use App\Modules\Identity\Contracts\AccountSignals;
use App\Modules\Orders\Contracts\RatableOrder;
use App\Modules\Orders\Contracts\RatableOrders;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Vendor\Contracts\StoreRatings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ratings of stores and drivers by the customers they served (RATING_SYSTEM.md Part A).
 * Eligibility is read through the Orders and Delivery contracts at the moment of rating.
 */
final class RatingService
{
    /** Moderator actions: from-statuses → to-status. */
    private const MODERATION = [
        'publish' => [['pending_moderation', 'hidden'], 'published'],
        'hide' => [['published', 'pending_moderation'], 'hidden'],
        'restore' => [['hidden'], 'published'],
        'remove' => [['published', 'pending_moderation', 'hidden'], 'removed'],
    ];

    public function __construct(
        private readonly RatableOrders $orders,
        private readonly DriverRatings $drivers,
        private readonly StoreRatings $stores,
        private readonly AccountSignals $signals,
    ) {}

    /**
     * Stores and drivers the customer can still rate.
     *
     * @return list<array{subject:string, order:RatableOrder, delivery:?DeliveredBy, rate_by:\DateTimeImmutable}>
     */
    public function opportunities(int $userId): array
    {
        $since = now()->subDays($this->windowDays())->toDateTimeImmutable();
        $orders = $this->orders->recentForCustomer($userId, $since, 50);
        if ($orders === []) {
            return [];
        }
        $deliveries = $this->drivers->deliveredBy(array_map(fn (RatableOrder $o) => $o->id, $orders));
        $rated = DB::table('ratings')->where('rater_id', $userId)
            ->where(function ($q) use ($orders, $deliveries) {
                $q->where(fn ($q) => $q->where('context_type', 'vendor_order')->whereIn('context_id', array_map(fn ($o) => $o->id, $orders)))
                    ->orWhere(fn ($q) => $q->where('context_type', 'delivery_job')->whereIn('context_id', array_map(fn ($d) => $d->jobId, array_values($deliveries))));
            })
            ->get(['context_type', 'context_id'])->map(fn ($r) => $r->context_type.':'.$r->context_id)->flip();

        $out = [];
        foreach ($orders as $o) {
            if ($o->status === 'completed' && $o->completedAt !== null && $o->completedAt >= $since && ! isset($rated['vendor_order:'.$o->id])) {
                $out[] = ['subject' => 'store', 'order' => $o, 'delivery' => $deliveries[$o->id] ?? null, 'rate_by' => $this->closes($o->completedAt)];
            }
            $d = $deliveries[$o->id] ?? null;
            if ($d !== null && $d->deliveredAt >= $since && ! isset($rated['delivery_job:'.$d->jobId]) && $d->driverUserId !== $userId) {
                $out[] = ['subject' => 'driver', 'order' => $o, 'delivery' => $d, 'rate_by' => $this->closes($d->deliveredAt)];
            }
        }

        return $out;
    }

    /**
     * @param  'store'|'driver'  $subject
     * @param  array<string,int>  $scores  category code => 1..5
     */
    public function rate(int $userId, string $vendorOrderUuid, string $subject, int $overall, array $scores, ?string $comment): object
    {
        $comment = $this->clean($comment);
        $order = $this->orders->forCustomer($userId, $vendorOrderUuid)
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        if ($subject === 'store') {
            if ($order->status !== 'completed' || $order->completedAt === null) {
                throw ProblemException::make(403, 'RATING_NOT_ELIGIBLE');
            }
            $opened = $order->completedAt;
            $target = ['subject_type' => 'store', 'subject_id' => $order->storeId, 'context_type' => 'vendor_order',
                'context_id' => $order->id, 'context_uuid' => $order->uuid, 'business_id' => $order->businessId];
            $businessId = $order->businessId;
        } else {
            $d = $this->drivers->deliveredBy([$order->id])[$order->id] ?? null;
            if ($d === null || $d->driverUserId === $userId) {
                throw ProblemException::make(403, 'RATING_NOT_ELIGIBLE');
            }
            $opened = $d->deliveredAt;
            $target = ['subject_type' => $d->driverType, 'subject_id' => $d->driverId, 'context_type' => 'delivery_job',
                'context_id' => $d->jobId, 'context_uuid' => $d->jobUuid, 'business_id' => $d->businessId];
            $businessId = $d->businessId;
        }
        if ($this->closes($opened) < now()->toDateTimeImmutable()) {
            throw ProblemException::make(409, 'RATING_WINDOW_CLOSED');
        }
        $existing = DB::table('ratings')->where('rater_id', $userId)->where('subject_type', $target['subject_type'])
            ->where('subject_id', $target['subject_id'])->where('context_type', $target['context_type'])
            ->where('context_id', $target['context_id'])->value('uuid');
        if ($existing !== null) {
            throw ProblemException::make(409, 'RATING_EXISTS', ['rating' => $existing]);
        }
        $reasons = $this->fraudReasons($userId, $businessId, $overall, $comment);
        $categories = $this->categoryIds($target['subject_type'], $scores);

        try {
            $rating = DB::transaction(function () use ($userId, $target, $overall, $scores, $categories, $comment, $reasons) {
                $status = $reasons === [] ? 'published' : 'pending_moderation';
                $uuid = (string) Str::uuid7();
                $id = DB::table('ratings')->insertGetId($target + [
                    'uuid' => $uuid, 'rater_id' => $userId, 'overall' => $overall, 'comment' => $comment, 'status' => $status,
                    'fraud_reasons' => json_encode($reasons), 'editable_until' => now()->addHours((int) config('tolbazar.ratings.edit_hours')),
                ]);
                $this->writeScores($id, $scores, $categories);
                if ($status === 'pending_moderation') {
                    $this->log($id, null, 'auto_hold', null, $status, implode(',', $reasons));
                } else {
                    $this->published($uuid, $target);
                }
                RecomputeAggregate::dispatch($target['subject_type'], $target['subject_id']);

                return DB::table('ratings')->where('id', $id)->first();
            });
        } catch (UniqueConstraintViolationException) {
            // The same rating sent twice at once: the first one won.
            throw ProblemException::make(409, 'RATING_EXISTS');
        }

        return $rating;
    }

    /** @param array<string,int>|null $scores */
    public function edit(int $userId, string $uuid, ?int $overall, ?array $scores, bool $hasComment, ?string $comment): object
    {
        $comment = $this->clean($comment);

        return DB::transaction(function () use ($userId, $uuid, $overall, $scores, $hasComment, $comment) {
            $r = $this->lock($uuid);
            if ($r === null || (int) $r->rater_id !== $userId || $r->status === 'removed') {
                throw ProblemException::make(404, 'NOT_FOUND');
            }
            if (now()->greaterThan($r->editable_until)) {
                throw ProblemException::make(409, 'RATING_NOT_EDITABLE');
            }
            $update = ['edited_at' => now(), 'updated_at' => now()];
            if ($overall !== null) {
                $update['overall'] = $overall;
            }
            if ($hasComment) {
                $update['comment'] = $comment;
            }
            if ($scores !== null) {
                $categories = $this->categoryIds($r->subject_type, $scores);
                DB::table('rating_scores')->where('rating_id', $r->id)->delete();
                $this->writeScores($r->id, $scores, $categories);
            }
            DB::table('ratings')->where('id', $r->id)->update($update);
            RecomputeAggregate::dispatch($r->subject_type, (int) $r->subject_id);

            return DB::table('ratings')->where('id', $r->id)->first();
        });
    }

    public function report(int $userId, string $uuid, string $reason, ?string $note): void
    {
        DB::transaction(function () use ($userId, $uuid, $reason, $note) {
            $r = $this->lock($uuid);
            if ($r === null || $r->status !== 'published' && $r->status !== 'pending_moderation') {
                throw ProblemException::make(404, 'NOT_FOUND');
            }
            try {
                DB::table('rating_reports')->insert(['rating_id' => $r->id, 'reporter_id' => $userId, 'reason' => $reason, 'note' => $note]);
            } catch (UniqueConstraintViolationException) {
                throw ProblemException::make(409, 'RATING_REPORTED');
            }
            $open = DB::table('rating_reports')->where('rating_id', $r->id)->where('status', 'open')->count();
            if ($r->status === 'published' && $open >= (int) config('tolbazar.ratings.auto_hide_reports')) {
                DB::table('ratings')->where('id', $r->id)->update(['status' => 'pending_moderation', 'updated_at' => now()]);
                $this->log($r->id, null, 'auto_hold', 'published', 'pending_moderation', "reports:$open");
                RecomputeAggregate::dispatch($r->subject_type, (int) $r->subject_id);
            }
        });
    }

    /** A store's one public reply. $businessId comes from the tenancy check. */
    public function respond(int $businessId, int $userId, string $uuid, string $body): object
    {
        $body = trim($body);
        if (ContactFilter::hasContact($body)) {
            throw ProblemException::make(422, 'RATING_COMMENT_CONTACT');
        }

        return DB::transaction(function () use ($businessId, $userId, $uuid, $body) {
            $r = $this->lock($uuid);
            if ($r === null || $r->subject_type !== 'store' || (int) $r->business_id !== $businessId || $r->status === 'removed') {
                throw ProblemException::make(404, 'NOT_FOUND');
            }
            try {
                DB::table('rating_responses')->insert(['rating_id' => $r->id, 'responder_id' => $userId, 'body' => $body]);
            } catch (UniqueConstraintViolationException) {
                throw ProblemException::make(409, 'RATING_RESPONSE_EXISTS');
            }

            return $r;
        });
    }

    public function moderate(int $moderatorId, string $uuid, string $action, string $reason): object
    {
        return DB::transaction(function () use ($moderatorId, $uuid, $action, $reason) {
            $r = $this->lock($uuid) ?? throw ProblemException::make(404, 'NOT_FOUND');
            if ($action === 'hide_response') {
                $n = DB::table('rating_responses')->where('rating_id', $r->id)->where('status', 'published')
                    ->update(['status' => 'hidden', 'updated_at' => now()]);
                if ($n === 0) {
                    throw ProblemException::make(409, 'RATING_STATUS_CONFLICT');
                }
                $this->log($r->id, $moderatorId, 'hide_response', $r->status, $r->status, $reason);
                Audit::record('ratings.hide_response', null, ['rating' => $uuid], ['reason' => $reason]);

                return $r;
            }
            [$from, $to] = self::MODERATION[$action];
            if (! in_array($r->status, $from, true)) {
                throw ProblemException::make(409, 'RATING_STATUS_CONFLICT', ['status' => $r->status]);
            }
            DB::table('ratings')->where('id', $r->id)->update(['status' => $to, 'updated_at' => now()]);
            $this->log($r->id, $moderatorId, $action, $r->status, $to, $reason);
            Audit::record("ratings.$action", null, ['rating' => $uuid, 'status' => $r->status], ['status' => $to, 'reason' => $reason]);
            if ($to === 'published') {
                $this->published($uuid, (array) $r);
            }
            RecomputeAggregate::dispatch($r->subject_type, (int) $r->subject_id);

            return DB::table('ratings')->where('id', $r->id)->first();
        });
    }

    /** Close the open reports of a rating as resolved (acted on) or dismissed (no action). */
    public function closeReports(int $moderatorId, string $uuid, string $outcome, ?string $reason): int
    {
        return DB::transaction(function () use ($moderatorId, $uuid, $outcome, $reason) {
            $r = $this->lock($uuid) ?? throw ProblemException::make(404, 'NOT_FOUND');
            $n = DB::table('rating_reports')->where('rating_id', $r->id)->where('status', 'open')
                ->update(['status' => $outcome, 'resolved_by' => $moderatorId, 'resolved_at' => now()]);
            $this->log($r->id, $moderatorId, $outcome === 'resolved' ? 'resolve_reports' : 'dismiss_reports', $r->status, $r->status, $reason);
            Audit::record("ratings.reports_$outcome", null, ['rating' => $uuid], ['reports' => $n]);

            return $n;
        });
    }

    private function windowDays(): int
    {
        return (int) config('tolbazar.ratings.window_days');
    }

    private function closes(\DateTimeInterface $opened): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface($opened)->modify('+'.$this->windowDays().' days');
    }

    private function clean(?string $comment): ?string
    {
        $comment = $comment !== null ? trim($comment) : null;
        if ($comment === '') {
            return null;
        }
        if (ContactFilter::hasContact($comment)) {
            throw ProblemException::make(422, 'RATING_COMMENT_CONTACT');
        }

        return $comment;
    }

    /** @return list<string> why a new rating is held for moderation (empty: publish) */
    private function fraudReasons(int $userId, ?int $businessId, int $overall, ?string $comment): array
    {
        $reasons = [];
        if ($businessId !== null) {
            $members = $this->stores->memberUserIds($businessId);
            if (in_array($userId, $members, true)) {
                throw ProblemException::make(403, 'RATING_OWN_STORE');
            }
            // A praising rating from an account linked to the business looks like self-promotion. Shared IPs are
            // common behind Afghan mobile carriers, so low scores from linked accounts are not held.
            $days = (int) config('tolbazar.ratings.linked_lookback_days');
            foreach ($overall >= 4 ? array_slice($members, 0, 25) : [] as $m) {
                if ($this->signals->linkReasons($userId, $m, null, $days) !== []) {
                    $reasons[] = 'linked_account';
                    break;
                }
            }
        }
        $created = $this->signals->accountCreatedAt($userId);
        if ($comment !== null && $created !== null && $created > now()->subDays((int) config('tolbazar.ratings.new_account_days'))) {
            $reasons[] = 'new_account';
        }
        $recent = DB::table('ratings')->where('rater_id', $userId)->where('created_at', '>', now()->subDay())->count();
        if ($recent >= (int) config('tolbazar.ratings.daily_limit')) {
            $reasons[] = 'velocity';
        }

        return $reasons;
    }

    /**
     * @param  array<string,int>  $scores
     * @return array<string,int> code => category id
     */
    private function categoryIds(string $subjectType, array $scores): array
    {
        if ($scores === []) {
            return [];
        }
        $type = $subjectType === 'vendor_driver' ? 'driver' : $subjectType;
        $ids = DB::table('rating_categories')->where('subject_type', $type)->where('is_active', true)->pluck('id', 'code')->all();
        $unknown = array_diff(array_keys($scores), array_keys($ids));
        if ($unknown !== []) {
            throw ProblemException::make(422, 'RATING_CATEGORY_UNKNOWN', ['categories' => array_values($unknown)]);
        }

        return $ids;
    }

    /** @param array<string,int> $scores @param array<string,int> $categories */
    private function writeScores(int $ratingId, array $scores, array $categories): void
    {
        foreach ($scores as $code => $score) {
            DB::table('rating_scores')->insert(['rating_id' => $ratingId, 'category_id' => $categories[$code], 'score' => $score]);
        }
    }

    private function lock(string $uuid): ?object
    {
        return Str::isUuid($uuid) ? DB::table('ratings')->where('uuid', $uuid)->lockForUpdate()->first() : null;
    }

    private function log(int $ratingId, ?int $moderatorId, string $action, ?string $from, ?string $to, ?string $reason): void
    {
        DB::table('rating_moderation_logs')->insert([
            'rating_id' => $ratingId, 'moderator_id' => $moderatorId, 'action' => $action,
            'from_status' => $from, 'to_status' => $to, 'reason' => $reason !== null ? mb_substr($reason, 0, 500) : null,
        ]);
    }

    private function published(string $uuid, array $r): void
    {
        Outbox::record('ratings.rating_published', 'rating', $uuid, [
            'rating_uuid' => $uuid, 'subject_type' => $r['subject_type'], 'context_type' => $r['context_type'],
            'context_uuid' => $r['context_uuid'],
        ]);
    }
}
