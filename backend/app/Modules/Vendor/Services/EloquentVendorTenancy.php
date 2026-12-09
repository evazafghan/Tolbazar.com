<?php

namespace App\Modules\Vendor\Services;

use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\TenantBusiness;
use App\Modules\Vendor\Contracts\TenantStore;
use App\Modules\Vendor\Contracts\VendorTenancy;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class EloquentVendorTenancy implements VendorTenancy
{
    public function __construct(private readonly VendorAccess $access) {}

    public function business(Request $request, string $businessUuid, string $ability): TenantBusiness
    {
        [$b, $m] = $this->access->business($request, $businessUuid, $ability);

        return new TenantBusiness($b->id, $b->uuid, $b->status, $m->role, $m->id, (array) $b->display_name);
    }

    public function store(TenantBusiness $business, string $storeUuid): TenantStore
    {
        $s = Store::query()->where('business_id', $business->id)
            ->where('uuid', Str::isUuid($storeUuid) ? $storeUuid : null)->first();

        return $s ? $this->map($s) : throw ProblemException::make(404, 'NOT_FOUND');
    }

    public function storeById(int $storeId): ?TenantStore
    {
        $s = Store::query()->find($storeId);

        return $s ? $this->map($s) : null;
    }

    public function storesByIds(array $storeIds): array
    {
        return Store::query()->whereIn('id', $storeIds)->get()->mapWithKeys(fn (Store $s) => [$s->id => $this->map($s)])->all();
    }

    public function storePhones(array $storeIds): array
    {
        return $storeIds === [] ? [] : Store::query()->whereIn('id', $storeIds)->pluck('phone', 'id')->all();
    }

    public function businessSummary(int $businessId): ?array
    {
        $b = Business::query()->find($businessId);

        return $b ? ['uuid' => $b->uuid, 'display_name' => (array) $b->display_name, 'status' => $b->status] : null;
    }

    public function businessIdByUuid(string $uuid): ?int
    {
        $id = Str::isUuid($uuid) ? Business::query()->where('uuid', $uuid)->value('id') : null;

        return $id === null ? null : (int) $id;
    }

    public function publicStoreBySlug(string $slug): ?TenantStore
    {
        $s = Store::query()->where('slug', $slug)->where('status', 'active')
            ->whereHas('business', fn ($q) => $q->where('status', Business::APPROVED))->first();

        return $s ? $this->map($s) : null;
    }

    private function map(Store $s): TenantStore
    {
        return new TenantStore($s->id, $s->uuid, $s->business_id, $s->slug, (array) $s->name, $s->status, $s->currency, $s->province_id, (int) $s->min_order_amount);
    }
}
