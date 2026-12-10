<?php

namespace App\Modules\Stars\Services;

use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Support\Facades\DB;

/**
 * Turns business events into Stars through the active, approved rules (STARS_ENGINE.md §3).
 * Every award is keyed by its source, so a repeated event adds nothing (scenario 16).
 */
final class StarEarner
{
    public function __construct(private readonly UserDirectory $users) {}

    /**
     * A store order completed (return window over). Payload from orders.vendor_order_completed:
     * customer_uuid, vendor_order_uuid, total, delivery_fee, customer_completed_orders.
     */
    public function purchaseCompleted(array $p): void
    {
        $user = isset($p['customer_uuid']) ? $this->users->findByUuid((string) $p['customer_uuid']) : null;
        if ($user === null) {
            return;
        }
        $source = ['source_type' => 'vendor_order', 'source_uuid' => (string) $p['vendor_order_uuid']];
        // What the customer paid for goods: after store discounts and any coupon, without delivery.
        $paid = max(0, (int) $p['total'] - (int) ($p['delivery_fee'] ?? 0));

        DB::transaction(function () use ($user, $p, $source, $paid) {
            $rule = $this->activeRule('purchase_amount');
            if ($rule !== null) {
                $cfg = json_decode($rule->config, true);
                $base = $paid >= (int) ($cfg['min_amount'] ?? 0) ? intdiv($paid, (int) $cfg['per_amount']) * (int) $cfg['stars'] : 0;
                $base = $this->capped($rule, $user->id, $base);
                if ($base > 0) {
                    $id = $this->ledger()->credit($user->id, 'earn', $base, "earn:purchase:vendor_order:{$source['source_uuid']}",
                        (int) $rule->pending_days, $this->expiry($rule), $source + ['rule_id' => $rule->id]);
                    if ($id !== null) {
                        $this->campaignBonus($rule, $user->id, $base, $source);
                    }
                }
            }
            if ((int) ($p['customer_completed_orders'] ?? 0) === 1 && ($first = $this->activeRule('first_order')) !== null) {
                $stars = $this->capped($first, $user->id, (int) $first->stars_fixed);
                if ($stars > 0) {
                    $this->ledger()->credit($user->id, 'earn', $stars, "earn:first_order:user:{$user->uuid}",
                        (int) $first->pending_days, $this->expiry($first), $source + ['rule_id' => $first->id]);
                }
            }
        });
    }

    /** identity.user_registered: user_uuid. */
    public function registered(array $p): void
    {
        $user = isset($p['user_uuid']) ? $this->users->findByUuid((string) $p['user_uuid']) : null;
        if ($user === null) {
            return;
        }
        DB::transaction(function () use ($user) {
            $rule = $this->activeRule('registration');
            if ($rule === null) {
                return;
            }
            $stars = $this->capped($rule, $user->id, (int) $rule->stars_fixed);
            if ($stars > 0) {
                $this->ledger()->credit($user->id, 'earn', $stars, "earn:registration:user:{$user->uuid}",
                    (int) $rule->pending_days, $this->expiry($rule), ['rule_id' => $rule->id, 'source_type' => 'user', 'source_uuid' => $user->uuid]);
            }
        });
    }

    /** The approved rule for a trigger valid now (database clock); highest priority, then newest. */
    public function activeRule(string $trigger): ?object
    {
        return DB::table('star_rules')->where('trigger', $trigger)->where('status', 'active')
            ->whereRaw('valid_from <= clock_timestamp()')->whereRaw('(valid_to IS NULL OR valid_to > clock_timestamp())')
            ->orderByDesc('priority')->orderByDesc('id')->first();
    }

    /** Cuts an award to what the rule's per-customer cap still allows in its period. Wallet must be locked. */
    private function capped(object $rule, int $userId, int $stars): int
    {
        $this->ledger()->lockWallet($userId);
        $q = DB::table('star_transactions')->where('user_id', $userId)->where('rule_id', $rule->id)->where('type', 'earn');
        if ($rule->period === 'once') {
            return $q->exists() ? 0 : $stars;
        }
        if ($rule->per_user_cap === null) {
            return $stars;
        }
        $since = match ($rule->period) {
            'day' => "date_trunc('day', clock_timestamp() AT TIME ZONE 'Asia/Kabul') AT TIME ZONE 'Asia/Kabul'",
            'month' => "date_trunc('month', clock_timestamp() AT TIME ZONE 'Asia/Kabul') AT TIME ZONE 'Asia/Kabul'",
            default => null,
        };
        $used = (int) $q->when($since, fn ($q) => $q->whereRaw("created_at >= $since"))->sum('stars');

        return max(0, min($stars, (int) $rule->per_user_cap - $used));
    }

    /** One approved campaign in its window for this rule adds a promo_bonus, within its budget. */
    private function campaignBonus(object $rule, int $userId, int $base, array $source): void
    {
        $c = DB::table('star_campaigns')->where('status', 'active')->whereRaw('? = ANY(rule_ids)', [$rule->id])
            ->whereRaw('starts_at <= clock_timestamp() AND ends_at > clock_timestamp()')
            ->orderByDesc('id')->lockForUpdate()->first();
        if ($c === null) {
            return;
        }
        $extra = intdiv($base * ((int) $c->multiplier_bps - 10000), 10000) + (int) $c->bonus_stars;
        if ($c->budget_stars !== null) {
            $extra = min($extra, (int) $c->budget_stars - (int) $c->spent_stars);
        }
        if ($extra <= 0) {
            return;
        }
        $id = $this->ledger()->credit($userId, 'promo_bonus', $extra, "promo:{$c->uuid}:{$source['source_type']}:{$source['source_uuid']}",
            (int) $rule->pending_days, $this->expiry($rule), $source + ['rule_id' => $rule->id, 'campaign_id' => $c->id]);
        if ($id !== null) {
            DB::table('star_campaigns')->where('id', $c->id)->update(['spent_stars' => DB::raw("spent_stars + $extra"), 'updated_at' => now()]);
        }
    }

    private function expiry(object $rule): ?int
    {
        return $rule->expiry_days !== null ? (int) $rule->expiry_days : null;
    }

    private function ledger(): StarLedger
    {
        return app(StarLedger::class);
    }
}
