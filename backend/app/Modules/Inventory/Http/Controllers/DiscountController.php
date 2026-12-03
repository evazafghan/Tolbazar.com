<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Inventory\Http\Resources\DiscountResource;
use App\Modules\Inventory\Models\Discount;
use App\Modules\Inventory\Services\OfferEvents;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Vendor\Contracts\TenantBusiness;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Vendor-funded discounts. `value` is basis points for `percent` (1500 = 15%) and minor
 * units for `fixed`. The best single discount applies to an offer; they never stack.
 */
final class DiscountController
{
    public function __construct(private readonly VendorTenancy $tenancy, private readonly ProductCatalog $catalog) {}

    public function index(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'discounts.view');
        $list = Discount::query()->where('business_id', $b->id)->orderByDesc('id')->limit(500)->get();

        return response()->json(['data' => $list->map(fn (Discount $d) => $this->present($d, $request))->all()]);
    }

    public function store(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'discounts.manage');
        $data = $request->validate($this->rules(true));
        $d = DB::transaction(function () use ($b, $data) {
            $d = new Discount;
            $d->business_id = $b->id;
            $this->apply($d, $data, $b);
            $d->save();
            OfferEvents::discountsChanged($b->id, $d->uuid);
            Audit::record('vendor.discount_created', $d, after: ['discount' => $d->uuid, 'scope' => $d->scope, 'type' => $d->type, 'value' => $d->value]);

            return $d;
        });

        return response()->json(['data' => $this->present($d->refresh(), $request)], 201);
    }

    public function update(Request $request, string $business, string $discount): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'discounts.manage');
        $this->find($b, $discount);
        $data = $request->validate($this->rules(false));
        $d = DB::transaction(function () use ($b, $discount, $data) {
            $d = $this->find($b, $discount, true);
            $before = $d->only(['type', 'value', 'starts_at', 'ends_at', 'is_active']);
            $this->apply($d, $data, $b);
            $d->save();
            OfferEvents::discountsChanged($b->id, $d->uuid);
            Audit::record('vendor.discount_updated', $d, $before, $d->only(array_keys($before)));

            return $d;
        });

        return response()->json(['data' => $this->present($d->refresh(), $request)]);
    }

    /** Deletes an unused discount; one that was already used can only be deactivated. */
    public function destroy(Request $request, string $business, string $discount): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'discounts.manage');
        DB::transaction(function () use ($b, $discount) {
            $d = $this->find($b, $discount, true);
            if ($d->uses_count > 0) {
                throw ProblemException::make(409, 'DISCOUNT_IN_USE');
            }
            $d->delete();
            OfferEvents::discountsChanged($b->id, $d->uuid);
            Audit::record('vendor.discount_deleted', $d, ['discount' => $d->uuid]);
        });

        return response()->json(null, 204);
    }

    private function find(TenantBusiness $b, string $uuid, bool $lock = false): Discount
    {
        $q = Discount::query()->where('business_id', $b->id)->where('uuid', Str::isUuid($uuid) ? $uuid : null);

        return ($lock ? $q->lockForUpdate() : $q)->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function apply(Discount $d, array $data, TenantBusiness $b): void
    {
        if (isset($data['name'])) {
            $d->name = Translations::clean($data['name']);
        }
        foreach (['type', 'value', 'starts_at', 'ends_at', 'max_uses', 'is_active'] as $f) {
            if (array_key_exists($f, $data)) {
                $d->{$f} = $data[$f];
            }
        }
        if (array_key_exists('scope', $data)) {
            $d->scope = $data['scope'];
            $d->scope_id = $this->resolveScope($b, $data['scope'], $data['scope_uuid'] ?? null);
        }
        if ($d->type === 'percent' && $d->value > 10000) {
            throw ProblemException::make(422, 'DISCOUNT_VALUE_INVALID', ['max_percent_bps' => 10000]);
        }
        if ($d->ends_at !== null && $d->ends_at <= $d->starts_at) {
            throw ProblemException::make(422, 'DISCOUNT_WINDOW_INVALID');
        }
    }

    /** Scope targets must belong to the same business (or be a category). */
    private function resolveScope(TenantBusiness $b, string $scope, ?string $uuid): ?int
    {
        if ($scope === 'business') {
            return null;
        }
        $id = $uuid === null ? null : match ($scope) {
            'store' => rescue(fn () => $this->tenancy->store($b, $uuid)->id, null, false),
            'category' => $this->catalog->categoryIdByUuid($uuid),
            'product' => $this->catalog->productIdForBusiness($b->id, $uuid),
            'variant' => $this->catalog->variantForBusiness($b->id, $uuid)?->id,
        };

        return $id ?? throw ProblemException::make(422, 'DISCOUNT_SCOPE_NOT_FOUND');
    }

    private function present(Discount $d, Request $request): array
    {
        $r = new DiscountResource($d);
        $r->scopeUuid = $d->scope_id === null ? null : match ($d->scope) {
            'store' => $this->tenancy->storeById($d->scope_id)?->uuid,
            default => $this->catalog->publicUuid($d->scope, $d->scope_id),
        };

        return $r->toArray($request);
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$req, new TranslatableText(120, 2)],
            'scope' => [$req, Rule::in(Discount::SCOPES)],
            'scope_uuid' => [$creating ? 'required_unless:scope,business' : 'sometimes', 'prohibited_if:scope,business', 'nullable', 'uuid'],
            'type' => [$req, Rule::in(['percent', 'fixed'])],
            'value' => [$req, 'integer', 'between:1,100000000000'],
            'starts_at' => [$req, 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'between:1,100000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
