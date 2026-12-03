<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Inventory\Contracts\OfferPricing;
use App\Modules\Inventory\Http\Resources\OfferResource;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Inventory\Services\OfferEvents;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\TenantBusiness;
use App\Modules\Vendor\Contracts\TenantStore;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Offers (a variant sold at a store, with its price) and their stock.
 * Prices are integer minor units (AFN ×100), never floats.
 */
final class OfferController
{
    private const MAX_AMOUNT = 100_000_000_000;

    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly ProductCatalog $catalog,
        private readonly StockService $stock,
        private readonly OfferPricing $pricing,
    ) {}

    public function index(Request $request, string $business, string $store): JsonResponse
    {
        [$b, $s] = $this->scope($request, $business, $store, 'inventory.view');
        $request->validate([
            'product_uuid' => ['sometimes', 'uuid'],
            'low_stock' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $q = StoreProduct::query()->where('store_id', $s->id)->with('inventory')->orderByDesc('id');
        if ($request->filled('product_uuid')) {
            $q->where('product_id', $this->catalog->productIdForBusiness($b->id, $request->input('product_uuid')) ?? 0);
        }
        if ($request->has('is_active')) {
            $q->where('is_active', $request->boolean('is_active'));
        }
        if ($request->boolean('low_stock')) {
            $q->whereHas('inventory', fn ($i) => $i->where('track_stock', true)->whereRaw('on_hand - reserved <= low_stock_threshold'));
        }
        $page = $q->cursorPaginate((int) $request->input('limit', 50));

        return response()->json([
            'data' => $this->present(collect($page->items()), $request),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    /** Offer a variant of one of the business's products at this store. */
    public function store(Request $request, string $business, string $store): JsonResponse
    {
        [$b, $s] = $this->scope($request, $business, $store, 'inventory.manage');
        if ($s->status === 'closed') {
            throw ProblemException::make(409, 'STORE_CLOSED');
        }
        $data = $request->validate($this->rules(true) + [
            'variant_uuid' => ['required', 'uuid'],
            'initial_stock' => ['sometimes', 'integer', 'between:0,10000000'],
        ]);
        $variant = $this->catalog->variantForBusiness($b->id, $data['variant_uuid'])
            ?? throw ProblemException::make(422, 'VARIANT_NOT_FOUND');
        $this->assertCompareAt($data, null);

        $offer = DB::transaction(function () use ($b, $s, $variant, $data, $request) {
            if (StoreProduct::query()->where('store_id', $s->id)->where('variant_id', $variant->id)->exists()) {
                throw ProblemException::make(409, 'OFFER_EXISTS');
            }
            $o = new StoreProduct([
                'price_amount' => $data['price_amount'], 'compare_at_amount' => $data['compare_at_amount'] ?? null,
                'is_active' => $data['is_active'] ?? true, 'max_per_order' => $data['max_per_order'] ?? null,
                'currency' => $s->currency,
            ]);
            $o->forceFill(['business_id' => $b->id, 'store_id' => $s->id, 'product_id' => $variant->productId, 'variant_id' => $variant->id])->save();
            Inventory::query()->create([
                'store_product_id' => $o->id,
                'track_stock' => $data['track_stock'] ?? true,
                'low_stock_threshold' => $data['low_stock_threshold'] ?? 0,
            ]);
            if (($data['initial_stock'] ?? 0) > 0 && ($data['track_stock'] ?? true)) {
                $this->stock->move($o, 'receive', $data['initial_stock'], $request->user()->getAuthIdentifier(), 'initial_stock');
            }
            OfferEvents::changed($o);
            Audit::record('vendor.offer_created', $o, after: ['offer' => $o->uuid, 'store' => $s->uuid, 'variant' => $variant->uuid, 'price' => $o->price_amount]);

            return $o;
        });

        return response()->json(['data' => $this->present(collect([$offer->load('inventory')]), $request)[0]], 201);
    }

    public function show(Request $request, string $business, string $store, string $offer): JsonResponse
    {
        [, $s] = $this->scope($request, $business, $store, 'inventory.view');

        return response()->json(['data' => $this->present(collect([$this->find($s, $offer)->load('inventory')]), $request)[0]]);
    }

    /** Price, activity, order limit and stock settings. Stock counts change only through `/stock`. */
    public function update(Request $request, string $business, string $store, string $offer): JsonResponse
    {
        [, $s] = $this->scope($request, $business, $store, 'inventory.manage');
        $this->find($s, $offer);
        $data = $request->validate($this->rules(false));

        $o = DB::transaction(function () use ($s, $offer, $data) {
            $o = $this->find($s, $offer, lock: true);
            $this->assertCompareAt($data, $o);
            $before = $o->only(['price_amount', 'compare_at_amount', 'is_active', 'max_per_order']);
            $o->fill(array_intersect_key($data, array_flip(['price_amount', 'compare_at_amount', 'is_active', 'max_per_order'])))->save();
            $inv = Inventory::query()->lockForUpdate()->findOrFail($o->id);
            if (array_key_exists('track_stock', $data) && $data['track_stock'] !== $inv->track_stock) {
                if (! $data['track_stock'] && $inv->reserved > 0) {
                    throw ProblemException::make(409, 'STOCK_HAS_RESERVATIONS');
                }
                $inv->track_stock = $data['track_stock'];
            }
            if (array_key_exists('low_stock_threshold', $data)) {
                $inv->low_stock_threshold = $data['low_stock_threshold'];
            }
            $inv->save();
            OfferEvents::changed($o);
            Audit::record('vendor.offer_updated', $o, $before, $o->only(array_keys($before)));

            return $o;
        });

        return response()->json(['data' => $this->present(collect([$o->load('inventory')]), $request)[0]]);
    }

    /**
     * Record a stock change. Either `type` + `qty` (receive, return, damage, adjust — adjust is
     * signed) or `set_on_hand` for a stock-take. Pass `expected_version` to reject concurrent edits.
     */
    public function stock(Request $request, string $business, string $store, string $offer): JsonResponse
    {
        [, $s] = $this->scope($request, $business, $store, 'inventory.manage');
        $this->find($s, $offer);
        $data = $request->validate([
            'type' => ['required_without:set_on_hand', 'prohibits:set_on_hand', Rule::in(['receive', 'return', 'damage', 'adjust'])],
            'qty' => ['required_with:type', 'integer', 'between:-10000000,10000000', 'not_in:0'],
            'set_on_hand' => ['required_without:type', 'integer', 'between:0,10000000'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
            'expected_version' => ['sometimes', 'integer', 'min:0'],
        ]);
        if (isset($data['type']) && $data['type'] !== 'adjust') {
            $data['qty'] = $data['type'] === 'damage' ? -abs($data['qty']) : abs($data['qty']);
        }

        $o = DB::transaction(function () use ($s, $offer, $data, $request) {
            $o = $this->find($s, $offer);
            $actor = $request->user()->getAuthIdentifier();
            isset($data['set_on_hand'])
                ? $this->stock->setOnHand($o, $data['set_on_hand'], $actor, $data['reason'] ?? null, $data['expected_version'] ?? null)
                : $this->stock->move($o, $data['type'], $data['qty'], $actor, $data['reason'] ?? null, $data['expected_version'] ?? null);

            return $o;
        });

        return response()->json(['data' => $this->present(collect([$o->load('inventory')]), $request)[0]]);
    }

    /** Stock ledger of the offer, newest first. */
    public function movements(Request $request, string $business, string $store, string $offer): JsonResponse
    {
        [, $s] = $this->scope($request, $business, $store, 'inventory.view');
        $request->validate(['limit' => ['sometimes', 'integer', 'between:1,100'], 'cursor' => ['sometimes', 'string', 'max:500']]);
        $o = $this->find($s, $offer);
        $page = InventoryMovement::query()->where('store_product_id', $o->id)->orderByDesc('id')->cursorPaginate((int) $request->input('limit', 50));

        return response()->json([
            'data' => array_map(fn (InventoryMovement $m) => [
                'type' => $m->type, 'qty' => $m->qty, 'on_hand_after' => $m->on_hand_after, 'reason' => $m->reason,
                'reference_type' => $m->reference_type, 'reference_id' => $m->reference_id,
                'created_at' => $m->created_at->toIso8601ZuluString(),
            ], $page->items()),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    /** @return array{0:TenantBusiness,1:TenantStore} */
    private function scope(Request $request, string $business, string $store, string $ability): array
    {
        $b = $this->tenancy->business($request, $business, $ability);

        return [$b, $this->tenancy->store($b, $store)];
    }

    private function find(TenantStore $s, string $uuid, bool $lock = false): StoreProduct
    {
        $q = StoreProduct::query()->where('store_id', $s->id)->where('uuid', Str::isUuid($uuid) ? $uuid : null);

        return ($lock ? $q->lockForUpdate() : $q)->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function present(Collection $offers, Request $request): array
    {
        $refs = $this->catalog->variants($offers->pluck('variant_id')->unique()->values()->all());
        OfferResource::$refs = [];
        foreach ($offers as $o) {
            $r = $refs[$o->variant_id] ?? null;
            OfferResource::$refs[$o->id] = $r ? ['product_uuid' => $r->productUuid, 'variant_uuid' => $r->uuid, 'sku' => $r->sku, 'product_status' => $r->productStatus] : [];
        }
        OfferResource::$quotes = $this->pricing->quote($offers->pluck('id')->all());

        return OfferResource::collection($offers)->toArray($request);
    }

    private function assertCompareAt(array $data, ?StoreProduct $o): void
    {
        $price = $data['price_amount'] ?? $o?->price_amount;
        $compare = array_key_exists('compare_at_amount', $data) ? $data['compare_at_amount'] : $o?->compare_at_amount;
        if ($compare !== null && $compare <= $price) {
            throw ProblemException::make(422, 'COMPARE_AT_NOT_HIGHER');
        }
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'price_amount' => [$req, 'integer', 'between:1,'.self::MAX_AMOUNT],
            'compare_at_amount' => ['sometimes', 'nullable', 'integer', 'between:1,'.self::MAX_AMOUNT],
            'is_active' => ['sometimes', 'boolean'],
            'max_per_order' => ['sometimes', 'nullable', 'integer', 'between:1,10000'],
            'track_stock' => ['sometimes', 'boolean'],
            'low_stock_threshold' => ['sometimes', 'integer', 'between:0,1000000'],
        ];
    }
}
