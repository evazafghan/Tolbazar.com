<?php

namespace App\Modules\Stars\Services;

use App\Modules\Shared\Support\MoneyPresenter as M;
use App\Modules\Shared\Support\Translations;
use Illuminate\Support\Carbon;

/** JSON shapes for Stars (customer and admin). Internal ids never leave. */
final class StarsPresenter
{
    public static function date(mixed $v): ?string
    {
        return $v === null ? null : Carbon::parse($v)->utc()->toIso8601ZuluString();
    }

    private static function text(?string $json): ?string
    {
        return $json === null ? null : Translations::resolve(json_decode($json, true));
    }

    public function wallet(?object $w, ?object $expiring): array
    {
        return [
            'available' => (int) ($w->available ?? 0),
            'pending' => (int) ($w->pending ?? 0),
            'total_earned' => (int) ($w->total_earned ?? 0),
            'total_redeemed' => (int) ($w->total_redeemed ?? 0),
            'total_expired' => (int) ($w->total_expired ?? 0),
            'frozen' => (bool) ($w->is_frozen ?? false),
            'expiring_soon' => $expiring && (int) $expiring->stars > 0
                ? ['stars' => (int) $expiring->stars, 'first_at' => self::date($expiring->first_at)] : null,
        ];
    }

    public function transaction(object $t): array
    {
        return [
            'uuid' => $t->uuid,
            'type' => $t->type,
            'stars' => (int) $t->stars,
            'status' => $t->status,
            'available_at' => self::date($t->available_at),
            'source' => $t->source_type ? ['type' => $t->source_type, 'uuid' => $t->source_uuid] : null,
            'note' => in_array($t->type, ['admin_award', 'admin_deduction'], true) ? $t->note : null,
            'created_at' => self::date($t->created_at),
        ];
    }

    public function reward(object $r): array
    {
        return [
            'uuid' => $r->uuid,
            'type' => $r->type,
            'name' => self::text($r->name),
            'description' => self::text($r->description),
            'cost_stars' => (int) $r->cost_stars,
            'value' => M::present((int) $r->value_amount, $r->currency),
            'min_order' => M::present((int) $r->min_order_amount, $r->currency),
            'valid_days' => (int) $r->valid_days,
            'in_stock' => $r->stock === null || (int) $r->stock > 0,
        ];
    }

    public function coupon(object $c): array
    {
        $status = $c->status === 'issued' && Carbon::parse($c->expires_at)->isPast() ? 'expired' : $c->status;

        return [
            'uuid' => $c->uuid,
            'code' => $c->code,
            'name' => self::text($c->name),
            'value' => M::present((int) $c->value_amount, $c->currency),
            'min_order' => M::present((int) $c->min_order_amount, $c->currency),
            'stars_cost' => (int) $c->stars_cost,
            'status' => $status,
            'expires_at' => self::date($c->expires_at),
            'used_at' => self::date($c->used_at),
        ];
    }

    public function redemption(object $r, object $reward, object $coupon): array
    {
        return [
            'uuid' => $r->uuid,
            'stars' => (int) $r->stars,
            'reward' => $this->reward($reward),
            'coupon' => $this->coupon($coupon),
            'created_at' => self::date($r->created_at),
        ];
    }

    // Admin

    public function rule(object $r): array
    {
        return [
            'uuid' => $r->uuid, 'trigger' => $r->trigger, 'config' => (object) json_decode($r->config, true),
            'stars_fixed' => $r->stars_fixed !== null ? (int) $r->stars_fixed : null, 'pending_days' => (int) $r->pending_days,
            'expiry_days' => $r->expiry_days !== null ? (int) $r->expiry_days : null,
            'per_user_cap' => $r->per_user_cap !== null ? (int) $r->per_user_cap : null, 'period' => $r->period,
            'priority' => (int) $r->priority, 'valid_from' => self::date($r->valid_from), 'valid_to' => self::date($r->valid_to),
            'status' => $r->status, 'note' => $r->note, 'approved_at' => self::date($r->approved_at), 'created_at' => self::date($r->created_at),
        ];
    }

    public function campaign(object $c, array $ruleUuids): array
    {
        return [
            'uuid' => $c->uuid, 'name' => self::text($c->name), 'multiplier_bps' => (int) $c->multiplier_bps,
            'bonus_stars' => (int) $c->bonus_stars, 'rules' => $ruleUuids, 'starts_at' => self::date($c->starts_at),
            'ends_at' => self::date($c->ends_at), 'budget_stars' => $c->budget_stars !== null ? (int) $c->budget_stars : null,
            'spent_stars' => (int) $c->spent_stars, 'status' => $c->status,
        ];
    }

    public function rewardAdmin(object $r): array
    {
        return $this->reward($r) + ['status' => $r->status, 'stock' => $r->stock !== null ? (int) $r->stock : null, 'sort' => (int) $r->sort];
    }

    public function adjustment(object $a, ?string $userUuid): array
    {
        return [
            'uuid' => $a->uuid, 'customer' => $userUuid, 'direction' => $a->direction, 'stars' => (int) $a->stars,
            'reason' => $a->reason, 'status' => $a->status, 'decision_note' => $a->decision_note,
            'decided_at' => self::date($a->decided_at), 'created_at' => self::date($a->created_at),
        ];
    }
}
