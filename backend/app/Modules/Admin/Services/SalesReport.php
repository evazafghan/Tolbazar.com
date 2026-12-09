<?php

namespace App\Modules\Admin\Services;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Orders\Contracts\SalesAnalytics;
use App\Modules\Shared\Support\MoneyPresenter as M;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Contracts\VendorTenancy;

/** Sales report JSON: counts as integers, amounts as money objects, stores and provinces by public refs. */
final class SalesReport
{
    private const MONEY = ['goods', 'completed_goods', 'delivery_fees', 'discounts'];

    public function __construct(
        private readonly SalesAnalytics $sales,
        private readonly VendorTenancy $tenancy,
        private readonly GeoDirectory $geo,
    ) {}

    public function build(ReportRange $range, int $topStores = 10): array
    {
        $raw = $this->sales->sales($range->from, $range->to, $range->timezone, $topStores);
        $c = $raw['currency'];
        $stores = $this->tenancy->storesByIds(array_column($raw['by_store'], 'store_id'));

        return [
            'from' => $range->fromDate, 'to' => $range->toDate, 'timezone' => $range->timezone, 'currency' => $c,
            'totals' => $this->figures($raw['totals'], $c),
            'by_day' => array_map(fn ($r) => ['date' => $r['date']] + $this->figures($r, $c), $raw['by_day']),
            'by_province' => array_map(function ($r) use ($c) {
                $p = $r['province_id'] === null ? null : $this->geo->provinceById($r['province_id']);

                return ['province' => $p?->toPublicArray()] + $this->figures($r, $c);
            }, $raw['by_province']),
            'top_stores' => array_map(function ($r) use ($c, $stores) {
                $s = $stores[$r['store_id']] ?? null;

                return ['store' => $s ? ['uuid' => $s->uuid, 'slug' => $s->slug, 'name' => Translations::resolve($s->name)] : null]
                    + $this->figures($r, $c);
            }, $raw['by_store']),
            'by_payment_method' => array_map(fn ($r) => ['payment_method' => $r['payment_method']] + $this->figures($r, $c), $raw['by_payment_method']),
        ];
    }

    /** The day-by-day table as CSV (amounts in minor units, so spreadsheets never round). */
    public function csv(array $report): string
    {
        $cols = ['date', 'store_orders', 'orders', 'cancelled', 'goods', 'completed_goods', 'delivery_fees', 'discounts'];
        $out = fopen('php://temp', 'r+');
        fputcsv($out, [...$cols, 'currency'], escape: '');
        foreach ($report['by_day'] as $r) {
            fputcsv($out, [...array_map(fn ($k) => is_array($r[$k]) ? $r[$k]['amount'] : $r[$k], $cols), $report['currency']], escape: '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    private function figures(array $r, string $c): array
    {
        $out = [];
        foreach (['store_orders', 'orders', 'cancelled', ...self::MONEY] as $k) {
            $out[$k] = in_array($k, self::MONEY, true) ? M::present((int) $r[$k], $c) : (int) $r[$k];
        }

        return $out;
    }
}
