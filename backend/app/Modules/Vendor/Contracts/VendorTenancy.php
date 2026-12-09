<?php

namespace App\Modules\Vendor\Contracts;

use Illuminate\Http\Request;

/**
 * Tenant resolution for other modules (Catalog, Inventory, …).
 * Same rules as Vendor's own endpoints: not a member → 404 NOT_FOUND,
 * a member whose role lacks the ability → 403 VENDOR_ROLE_FORBIDDEN.
 */
interface VendorTenancy
{
    /** Resolves the caller's business by public uuid and checks the ability. */
    public function business(Request $request, string $businessUuid, string $ability): TenantBusiness;

    /** Resolves a store that belongs to $business (404 otherwise). */
    public function store(TenantBusiness $business, string $storeUuid): TenantStore;

    /** Store by internal id, any status (null if it does not exist). */
    public function storeById(int $storeId): ?TenantStore;

    /** @param list<int> $storeIds @return array<int,TenantStore> */
    public function storesByIds(array $storeIds): array;

    /** @return array{uuid:string,display_name:array<string,string>,status:string}|null */
    public function businessSummary(int $businessId): ?array;

    /** Internal id of a business by public uuid, any status (null if it does not exist). */
    public function businessIdByUuid(string $uuid): ?int;

    /** Public phone numbers of stores (E.164), for enquiry-only listings. @param list<int> $storeIds @return array<int,string> */
    public function storePhones(array $storeIds): array;

    /** A store customers may see: store active and business approved. */
    public function publicStoreBySlug(string $slug): ?TenantStore;
}
