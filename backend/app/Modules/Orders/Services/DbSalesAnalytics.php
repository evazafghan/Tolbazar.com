<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Contracts\SalesAnalytics;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DbSalesAnalytics implements SalesAnalytics
{
    private const CANCELLED = "('cancelled','rejected')";

    public function sales(CarbonImmutable $from, CarbonImmutable $to, string $timezone, int $topStores = 10): array
    {
        $tz = $timezone;
        $base = fn (): Builder => DB::table('vendor_orders as vo')->join('orders as o', 'o.id', '=', 'vo.order_id')
            ->where('o.placed_at', '>=', $from)->where('o.placed_at', '<', $to);

        $figures = 'COUNT(*)::int AS store_orders, COUNT(DISTINCT vo.order_id)::int AS orders, '
            .'COUNT(*) FILTER (WHERE vo.status IN '.self::CANCELLED.')::int AS cancelled, '
            .'COALESCE(SUM(vo.subtotal_amount) FILTER (WHERE vo.status NOT IN '.self::CANCELLED.'), 0)::bigint AS goods, '
            ."COALESCE(SUM(vo.subtotal_amount) FILTER (WHERE vo.status = 'completed'), 0)::bigint AS completed_goods, "
            .'COALESCE(SUM(vo.delivery_fee_amount) FILTER (WHERE vo.status NOT IN '.self::CANCELLED.'), 0)::bigint AS delivery_fees, '
            .'COALESCE(SUM(vo.discount_amount + vo.stars_discount_amount) FILTER (WHERE vo.status NOT IN '.self::CANCELLED.'), 0)::bigint AS discounts';

        $ints = fn (object $r, array $keys): array => array_map(fn ($k) => (int) $r->{$k}, array_combine($keys, $keys));
        $keys = ['store_orders', 'orders', 'cancelled', 'goods', 'completed_goods', 'delivery_fees', 'discounts'];
        $zero = array_fill_keys($keys, 0);

        $totals = $ints($base()->selectRaw($figures)->first(), $keys);

        $day = 'to_char((o.placed_at AT TIME ZONE ?)::date, \'YYYY-MM-DD\')';
        $days = $base()->selectRaw("$day AS date, $figures", [$tz])->groupByRaw('1')->get()->keyBy('date');
        $byDay = [];
        $lastDay = $to->setTimezone($tz)->subSecond()->startOfDay();
        foreach (CarbonPeriod::create($from->setTimezone($tz)->startOfDay(), '1 day', $lastDay) as $d) {
            $date = $d->format('Y-m-d');
            $byDay[] = ['date' => $date] + (isset($days[$date]) ? $ints($days[$date], $keys) : $zero);
        }

        $byProvince = $base()->leftJoin('order_addresses as a', 'a.order_id', '=', 'o.id')
            ->selectRaw("a.province_id, $figures")->groupBy('a.province_id')->orderByDesc('goods')->get()
            ->map(fn ($r) => ['province_id' => $r->province_id === null ? null : (int) $r->province_id] + $ints($r, $keys))->all();

        $byStore = $base()->selectRaw("vo.store_id, $figures")->groupBy('vo.store_id')
            ->orderByDesc('goods')->orderBy('vo.store_id')->limit($topStores)->get()
            ->map(fn ($r) => ['store_id' => (int) $r->store_id] + $ints($r, $keys))->all();

        $byMethod = $base()->selectRaw("o.payment_method, $figures")->groupBy('o.payment_method')->orderBy('o.payment_method')->get()
            ->map(fn ($r) => ['payment_method' => $r->payment_method] + $ints($r, $keys))->all();

        $currency = (string) ($base()->value('vo.currency') ?? 'AFN');

        return [
            'currency' => $currency, 'totals' => $totals, 'by_day' => $byDay,
            'by_province' => $byProvince, 'by_store' => $byStore, 'by_payment_method' => $byMethod,
        ];
    }
}
