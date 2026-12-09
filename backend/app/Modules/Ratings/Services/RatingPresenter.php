<?php

namespace App\Modules\Ratings\Services;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** JSON for ratings. The public never sees a rater's phone or uuid (RATING_SYSTEM.md §A5). */
final class RatingPresenter
{
    public function __construct(private readonly UserDirectory $users, private readonly VendorTenancy $tenancy) {}

    /**
     * @param  Collection<int,object>  $rows  ratings rows
     * @param  'public'|'owner'|'vendor'|'admin'  $view
     * @return list<array<string,mixed>>
     */
    public function many(Collection $rows, string $view): array
    {
        if ($rows->isEmpty()) {
            return [];
        }
        $ids = $rows->pluck('id')->all();
        $scores = DB::table('rating_scores as s')->join('rating_categories as c', 'c.id', '=', 's.category_id')
            ->whereIn('s.rating_id', $ids)->orderBy('c.sort')->get(['s.rating_id', 'c.code', 's.score'])->groupBy('rating_id');
        $responses = DB::table('rating_responses')->whereIn('rating_id', $ids)
            ->when($view !== 'admin', fn ($q) => $q->where('status', 'published'))->get()->keyBy('rating_id');
        $raters = $this->users->findMany($rows->pluck('rater_id')->map(fn ($v) => (int) $v)->all());
        $stores = $view === 'public' ? [] : $this->tenancy->storesByIds(
            $rows->where('subject_type', 'store')->pluck('subject_id')->map(fn ($v) => (int) $v)->unique()->values()->all());
        $reports = $view === 'admin'
            ? DB::table('rating_reports')->whereIn('rating_id', $ids)->where('status', 'open')
                ->selectRaw('rating_id, count(*) AS n')->groupBy('rating_id')->pluck('n', 'rating_id')
            : collect();

        return $rows->map(function ($r) use ($view, $scores, $responses, $raters, $stores, $reports) {
            $resp = $responses[$r->id] ?? null;
            $out = [
                'uuid' => $r->uuid,
                'overall' => (int) $r->overall,
                'scores' => (object) ($scores[$r->id] ?? collect())->mapWithKeys(fn ($s) => [$s->code => (int) $s->score])->all(),
                'comment' => $r->comment,
                'rater' => ['name' => self::shortName(($raters[(int) $r->rater_id] ?? null)?->name)],
                'edited' => $r->edited_at !== null,
                'created_at' => self::iso($r->created_at),
                'response' => $resp ? ['body' => $resp->body, 'created_at' => self::iso($resp->created_at)]
                    + ($view === 'admin' ? ['status' => $resp->status] : []) : null,
            ];
            if ($view === 'public') {
                return $out;
            }
            $store = $r->subject_type === 'store' ? ($stores[(int) $r->subject_id] ?? null) : null;
            $out += [
                'subject' => [
                    'type' => $r->subject_type,
                    'store' => $store ? ['uuid' => $store->uuid, 'slug' => $store->slug, 'name' => Translations::resolve($store->name)] : null,
                ],
                'context' => ['type' => $r->context_type, 'uuid' => $r->context_uuid],
                'status' => $r->status,
            ];
            if ($view === 'owner') {
                $out['editable_until'] = self::iso($r->editable_until);
                $out['can_edit'] = $r->status !== 'removed' && now()->lessThan($r->editable_until);
            }
            if ($view === 'admin') {
                $out['rater']['uuid'] = ($raters[(int) $r->rater_id] ?? null)?->uuid;
                $out['fraud_reasons'] = json_decode($r->fraud_reasons, true);
                $out['open_reports'] = (int) ($reports[$r->id] ?? 0);
            }

            return $out;
        })->values()->all();
    }

    public function one(object $row, string $view): array
    {
        return $this->many(collect([$row]), $view)[0];
    }

    /**
     * Summary of a subject's published ratings: average, count, 1–5 distribution, category averages.
     *
     * @param  list<string>  $subjectTypes
     */
    public function summary(array $subjectTypes, int $subjectId): array
    {
        $dist = DB::table('ratings')->whereIn('subject_type', $subjectTypes)->where('subject_id', $subjectId)
            ->where('status', 'published')->selectRaw('overall, count(*) AS n')->groupBy('overall')->pluck('n', 'overall');
        $count = (int) $dist->sum();
        $total = $dist->reduce(fn ($c, $n, $k) => $c + $n * $k, 0);
        $cats = DB::table('rating_scores as s')->join('ratings as r', 'r.id', '=', 's.rating_id')
            ->join('rating_categories as c', 'c.id', '=', 's.category_id')
            ->whereIn('r.subject_type', $subjectTypes)->where('r.subject_id', $subjectId)->where('r.status', 'published')
            ->groupBy('c.id', 'c.code', 'c.name', 'c.sort')->orderBy('c.sort')
            ->selectRaw('c.code, c.name, round(avg(s.score)::numeric, 2) AS average, count(*) AS n')->get();

        return [
            'average' => $count > 0 ? round($total / $count, 2) : null,
            'count' => $count,
            'distribution' => (object) collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($k) => [(string) $k => (int) ($dist[$k] ?? 0)])->all(),
            'categories' => $cats->map(fn ($c) => [
                'code' => $c->code, 'name' => Translations::resolve(json_decode($c->name, true)),
                'average' => (float) $c->average, 'count' => (int) $c->n,
            ])->all(),
        ];
    }

    /** "Ahmad Karimi" → "Ahmad K."; null when the account has no name. */
    public static function shortName(?string $name): ?string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $parts) {
            return null;
        }

        return count($parts) > 1 ? $parts[0].' '.mb_substr($parts[1], 0, 1).'.' : $parts[0];
    }

    private static function iso(?string $ts): ?string
    {
        return $ts ? (new \DateTimeImmutable($ts))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null;
    }
}
