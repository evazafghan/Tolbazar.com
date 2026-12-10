<?php

namespace App\Modules\Catalog\Contracts;

/** Read access to the catalog for Inventory, Search and (later) Orders. */
interface ProductCatalog
{
    /** A variant of a (non-deleted) product of $businessId, or null. */
    public function variantForBusiness(int $businessId, string $variantUuid): ?VariantRef;

    /** @param list<int> $variantIds @return array<int,VariantRef> keyed by variant id */
    public function variants(array $variantIds): array;

    /** Product id for a product of $businessId (null if missing/deleted). */
    public function productIdForBusiness(int $businessId, string $productUuid): ?int;

    /** Category id by uuid (any status), or null. */
    public function categoryIdByUuid(string $uuid): ?int;

    /** Active category id by slug, or null. */
    public function activeCategoryIdBySlug(string $slug): ?int;

    /** Root → … → category. @return list<int> */
    public function categoryPath(int $categoryId): array;

    /** The category and all its descendants. @return list<int> */
    public function categoryWithDescendants(int $categoryId): array;

    /** Names (all locales) of the category and its ancestors, for search. @return list<string> */
    public function categoryNames(int $categoryId): array;

    /** A category for display elsewhere (e.g. auctions). @return array{uuid:string,slug:string,name:array<string,string>,is_active:bool,vertical:string}|null */
    public function categorySummary(int $categoryId): ?array;

    /** Public uuid of a category, product or variant by internal id. */
    public function publicUuid(string $type, int $id): ?string;

    /**
     * Customer-facing product content (approved, not deleted), localized for the request.
     *
     * @return array<string,mixed>|null
     */
    public function publicProduct(string $productUuid): ?array;

    /** Category of each product, by product UUID (unknown products are left out). @param list<string> $productUuids @return array<string, int> */
    public function categoriesOfProducts(array $productUuids): array;
}
