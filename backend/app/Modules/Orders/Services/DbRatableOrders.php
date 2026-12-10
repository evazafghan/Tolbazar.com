<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Contracts\RatableOrder;
use App\Modules\Orders\Contracts\RatableOrders;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DbRatableOrders implements RatableOrders
{
    public function forCustomer(int $userId, string $vendorOrderUuid): ?RatableOrder
    {
        if (! Str::isUuid($vendorOrderUuid)) {
            return null;
        }
        $row = $this->query()->where('vo.uuid', $vendorOrderUuid)->where('o.user_id', $userId)->first();

        return $row ? $this->map($row) : null;
    }

    public function recentForCustomer(int $userId, \DateTimeInterface $since, int $limit): array
    {
        return $this->query()->where('o.user_id', $userId)
            ->whereIn('vo.status', ['delivered', 'picked_up', 'completed', 'return_requested', 'returned', 'refunded'])
            ->where(fn ($q) => $q->where('vo.completed_at', '>=', $since)->orWhere('vo.handed_over_at', '>=', $since))
            ->orderByDesc('vo.id')->limit($limit)->get()->map(fn ($r) => $this->map($r))->all();
    }

    public function byIds(array $ids): array
    {
        $out = [];
        foreach ($this->query()->whereIn('vo.id', $ids)->get() as $r) {
            $out[(int) $r->id] = $this->map($r);
        }

        return $out;
    }

    private function query()
    {
        return DB::table('vendor_orders as vo')->join('orders as o', 'o.id', '=', 'vo.order_id')
            ->select('vo.id', 'vo.uuid', 'vo.number', 'o.user_id', 'vo.store_id', 'vo.business_id', 'vo.status',
                'vo.fulfillment_method', 'vo.completed_at');
    }

    private function map(object $r): RatableOrder
    {
        return new RatableOrder((int) $r->id, $r->uuid, $r->number, (int) $r->user_id, (int) $r->store_id,
            (int) $r->business_id, $r->status, $r->fulfillment_method,
            $r->completed_at ? new \DateTimeImmutable($r->completed_at) : null);
    }
}
