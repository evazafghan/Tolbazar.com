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
        $rules = DB::select("SELECT id, scope, scope_id, rate_bps FROM commission_rules
                              WHERE stream = 'product' AND status = 'active' AND valid_from <= now()
                                AND (valid_to IS NULL OR valid_to > now())
                              ORDER BY priority DESC, id DESC");
        $first = function (string $scope, ?int $scopeId) use ($rules): ?CommissionRate {
            foreach ($rules as $r) {
                if ($r->scope === $scope && ($scopeId === null || (int) $r->scope_id === $scopeId)) {
                    return new CommissionRate((int) $r->id, (int) $r->rate_bps);
                }
            }

            return null;
        };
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
                    foreach (array_reverse($this->catalog->categoryPath($cat)) as $id) {
                        if (($byCategory[$cat] = $first('category', $id)) !== null) {
                            break;
                        }
                    }
                }
                $rate = $byCategory[$cat];
            }
            $out[$uuid] = $rate ?? $global ?? new CommissionRate(null, 0);
        }

        return $out;
    }
}
