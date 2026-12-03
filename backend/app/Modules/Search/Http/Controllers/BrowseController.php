<?php

namespace App\Modules\Search\Http\Controllers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Search\Engines\SearchQuery;
use App\Modules\Search\Services\ListingPresenter;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Public catalog browsing and search. Only offers customers may see are ever returned. */
final class BrowseController
{
    public function __construct(
        private readonly SearchEngine $engine,
        private readonly ListingPresenter $listings,
        private readonly ProductCatalog $catalog,
        private readonly VendorTenancy $tenancy,
    ) {}

    /**
     * Search listings (one per store and product). Prices are minor units (AFN ×100).
     *
     * @unauthenticated
     */
    public function index(Request $request): JsonResponse
    {
        return $this->search($request, null);
    }

    /**
     * Listings of one public store.
     *
     * @unauthenticated
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        $store = $this->tenancy->publicStoreBySlug(strtolower($slug)) ?? throw ProblemException::make(404, 'NOT_FOUND');

        return $this->search($request, $store->uuid);
    }

    /**
     * A product with all visible offers (cheapest in-stock first). 404 unless at least one
     * active store of an approved business sells it.
     *
     * @unauthenticated
     */
    public function show(Request $request, string $product): JsonResponse
    {
        $content = $this->catalog->publicProduct($product) ?? throw ProblemException::make(404, 'NOT_FOUND');
        $productId = (int) DB::table('search_offers')->where('product_uuid', $product)->value('product_id');
        $offers = $productId ? $this->listings->offersForProduct($productId) : [];
        if ($offers === []) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        $response = response()->json(['data' => $content + ['offers' => array_map(fn ($o) => array_diff_key($o, ['product' => 1]), $offers)]])
            ->setPublic()->setMaxAge(30);
        $response->setEtag(hash('xxh128', $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    private function search(Request $request, ?string $storeUuid): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category' => ['sometimes', 'string', 'max:60'],
            'province' => ['sometimes', 'string', 'max:8'],
            'min_price' => ['sometimes', 'integer', 'min:0'],
            'max_price' => ['sometimes', 'integer', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'condition' => ['sometimes', Rule::in(['new', 'used', 'refurbished'])],
            'sort' => ['sometimes', Rule::in(['relevance', 'price_asc', 'price_desc', 'newest'])],
            'page' => ['sometimes', 'integer', 'between:1,200'],
            'per_page' => ['sometimes', 'integer', 'between:1,60'],
        ]);
        $categoryIds = null;
        if (isset($data['category'])) {
            $id = $this->catalog->activeCategoryIdBySlug(strtolower($data['category']))
                ?? throw ProblemException::make(404, 'NOT_FOUND');
            $categoryIds = [$id];
        }
        $q = new SearchQuery(
            text: trim((string) ($data['q'] ?? '')),
            categoryIds: $categoryIds,
            provinceCode: isset($data['province']) ? strtoupper($data['province']) : null,
            storeUuid: $storeUuid,
            minPrice: $data['min_price'] ?? null,
            maxPrice: $data['max_price'] ?? null,
            inStock: array_key_exists('in_stock', $data) ? (bool) $request->boolean('in_stock') : null,
            condition: $data['condition'] ?? null,
            sort: $data['sort'] ?? 'relevance',
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 24),
        );
        $result = $this->engine->search($q);

        return response()->json([
            'data' => $this->listings->listings($result->offerUuids),
            'meta' => ['page' => $q->page, 'per_page' => $q->perPage, 'total' => $result->total],
        ]);
    }
}
