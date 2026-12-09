<?php

namespace App\Modules\Vendor\Services;

use App\Modules\Vendor\Contracts\StoreRatings;
use Illuminate\Support\Facades\DB;

final class DbStoreRatings implements StoreRatings
{
    public function memberUserIds(int $businessId): array
    {
        return DB::table('business_members')->where('business_id', $businessId)
            ->whereIn('status', ['invited', 'active'])->pluck('user_id')->map(fn ($v) => (int) $v)->all();
    }

    public function recordAggregate(int $storeId, ?float $average, int $count, ?float $score): void
    {
        DB::table('stores')->where('id', $storeId)
            ->update(['rating_avg' => $average, 'rating_count' => $count, 'rating_score' => $score]);
    }
}
