<?php

namespace App\Modules\Finance\Services;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Finance\Contracts\CommissionRate;
use App\Modules\Finance\Contracts\CommissionRates;
use Illuminate\Support\Facades\DB;

final class RuleCommissionRates implements CommissionRates
{
    public function __construct(private readonly ProductCatalog $catalog) {}

    public function forProducts(int $businessId, array $productUuids): array
    {
        $first = $this->matcher('product');
        $business = $first('business', $businessId);
        $global = $first('global', null);
        $categories = $business === null ? $this->catalog->categoriesOfProducts($productUuids) : [];

        $out = [];
        $byCategory = [];
        foreach (array_unique($productUuids) as $uuid) {
            $rate = $business;
            if ($rate === null && isset($categories[$uuid])) {
                $cat = $categories[$uuid];
                if (! array_key_exists($cat, $byCategory)) {
                    $byCategory[$cat] = null;
                    // Nearest first: the category, then its parent, … up to the root.
                    $byCategory[$cat] = $this->nearestCategory($first, $cat);
                }
                $rate = $byCategory[$cat];
            }
            $out[$uuid] = $rate ?? $global ?? new CommissionRate(null, 0);
        }

        return $out;
    }

    public function forAuction(int $categoryId): CommissionRate
    {
        $first = $this->matcher('auction');

        return $this->nearestCategory($first, $categoryId) ?? $first('global', null) ?? new CommissionRate(null, 0);
    }

    /** Nearest first: the category, then its parent, … up to the root. */
    private function nearestCategory(callable $first, int $categoryId): ?CommissionRate
    {
        foreach (array_reverse($this->catalog->categoryPath($categoryId)) as $id) {
            if (($rate = $first('category', $id)) !== null) {
                return $rate;
            }
        }

        return null;
    }

    /** @return callable(string, ?int): ?CommissionRate — first active rule of $stream for a scope (priority, then newest). */
    private function matcher(string $stream): callable
    {
        $rules = DB::select('SELECT id, scope, scope_id, rate_bps FROM commission_rules
                              WHERE stream = ? AND status = \'active\' AND valid_from <= clock_timestamp()
                                AND (valid_to IS NULL OR valid_to > clock_timestamp())
                              ORDER BY priority DESC, id DESC', [$stream]);

        return function (string $scope, ?int $scopeId) use ($rules): ?CommissionRate {
            foreach ($rules as $r) {
                if ($r->scope === $scope && ($scopeId === null || (int) $r->scope_id === $scopeId)) {
                    return new CommissionRate((int) $r->id, (int) $r->rate_bps);
                }
            }

            return null;
        };
    }
}
