<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Shared\Support\PhoneNumber;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\AfghanMobile;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Vendor\Http\Resources\StoreResource;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\Store;
use App\Modules\Vendor\Services\VendorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Stores (branches) of a business — acceptance scenario 3.
 * A store can be created while the business is under review, but it can only go
 * `active` (visible to customers) once the business is approved, its opening hours
 * are set and it offers at least one fulfilment method.
 */
final class StoreController
{
    private const MAX_STORES = 50;

    private const RESERVED_SLUGS = ['admin', 'api', 'vendor', 'www', 'stores', 'store', 'tolbazar', 'help', 'support', 'login', 'new'];

    private const LAT = [29.3, 38.6];

    private const LNG = [60.4, 75.0];

    public function __construct(private readonly VendorAccess $access, private readonly GeoDirectory $geo) {}

    public function index(Request $request, string $business): AnonymousResourceCollection
    {
        [$b] = $this->access->business($request, $business, 'stores.view');

        return StoreResource::collection($b->stores()->with(['hours', 'deliverySettings'])->orderBy('id')->get());
    }

    public function store(Request $request, string $business): JsonResponse
    {
        [$b] = $this->access->business($request, $business, 'stores.manage');
        if (in_array($b->status, [Business::SUSPENDED, Business::REJECTED], true)) {
            throw ProblemException::make(409, 'BUSINESS_NOT_ELIGIBLE', ['status' => $b->status]);
        }
        $data = $request->validate($this->rules(true));

        $store = DB::transaction(function () use ($b, $data) {
            DB::table('businesses')->where('id', $b->id)->lockForUpdate()->first();
            if ($b->stores()->count() >= self::MAX_STORES) {
                throw ProblemException::make(422, 'STORE_LIMIT_REACHED', ['limit' => self::MAX_STORES]);
            }
            $s = new Store;
            $this->apply($s, $data);
            $s->business_id = $b->id;
            $s->status = 'draft';
            $s->save();
            Audit::record('vendor.store_created', $b, after: ['store' => $s->uuid, 'slug' => $s->slug]);

            return $s;
        });

        return (new StoreResource($this->reload($b, $store->uuid)))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $business, string $store): StoreResource
    {
        [$b, , $s] = $this->access->store($request, $business, $store, 'stores.view');

        return new StoreResource($this->reload($b, $s->uuid));
    }

    /** Edit a store, including `status` (draft | active | paused | closed). */
    public function update(Request $request, string $business, string $store): StoreResource
    {
        [$b, , $s] = $this->access->store($request, $business, $store, 'stores.manage');
        $data = $request->validate($this->rules(false, $s->id));

        DB::transaction(function () use ($b, $s, $data) {
            $before = $s->only(['status', 'slug', 'supports_platform_delivery', 'supports_pickup']);
            $this->apply($s, $data);
            if (isset($data['status']) && $data['status'] !== $s->getOriginal('status')) {
                $this->assertStatusChange($b, $s, $data['status']);
                $s->status = $data['status'];
            }
            $statusChanged = $s->isDirty('status');
            $s->save();
            Audit::record('vendor.store_updated', $b, ['store' => $s->uuid] + $before, $s->only(array_keys($before)));
            // Search projections re-index the store's offers on any visible change.
            Outbox::record('vendor.store_updated', 'store', $s->uuid, ['store_uuid' => $s->uuid, 'store_id' => $s->id, 'status_changed' => $statusChanged]);
        });

        return new StoreResource($this->reload($b, $s->uuid));
    }

    private function assertStatusChange(Business $b, Store $s, string $to): void
    {
        if ($s->getOriginal('status') === 'closed') {
            throw ProblemException::make(409, 'STORE_CLOSED');
        }
        if ($to === 'active') {
            $missing = [];
            if ($b->status !== Business::APPROVED) {
                $missing[] = 'business_approved';
            }
            if ($s->hours()->count() < 7) {
                $missing[] = 'opening_hours';
            }
            if ($s->fulfillmentMethods() === []) {
                $missing[] = 'fulfillment_method';
            }
            if ($missing !== []) {
                throw ProblemException::make(409, 'STORE_NOT_READY', ['missing' => $missing]);
            }
        }
    }

    private function reload(Business $b, string $uuid): Store
    {
        return $b->stores()->where('uuid', $uuid)->with(['hours', 'deliverySettings'])->firstOrFail();
    }

    private function rules(bool $creating, ?int $ignoreId = null): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$req, new TranslatableText(120, 2)],
            'slug' => [$req, 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::notIn(self::RESERVED_SLUGS),
                Rule::unique('stores', 'slug')->ignore($ignoreId)],
            'description' => ['sometimes', 'nullable', new TranslatableText(2000)],
            'phone' => [$req, 'string', 'max:32', new AfghanMobile],
            'province_code' => [$req, 'string', 'max:8'],
            'address_text' => [$req, 'string', 'min:3', 'max:500'],
            'location' => [$req, 'array:lat,lng'],
            'location.lat' => [$creating ? 'required' : 'required_with:location', 'numeric', 'between:'.implode(',', self::LAT)],
            'location.lng' => [$creating ? 'required' : 'required_with:location', 'numeric', 'between:'.implode(',', self::LNG)],
            'supports_platform_delivery' => ['sometimes', 'boolean'],
            'supports_pickup' => ['sometimes', 'boolean'],
            'pickup_instructions' => ['sometimes', 'nullable', new TranslatableText(1000)],
            'min_order_amount' => ['sometimes', 'integer', 'min:0', 'max:100000000000'],
            'prep_time_minutes' => ['sometimes', 'integer', 'between:0,1440'],
            'status' => [$creating ? 'prohibited' : 'sometimes', Rule::in(['draft', 'active', 'paused', 'closed'])],
        ];
    }

    private function apply(Store $s, array $data): void
    {
        foreach (['slug', 'address_text', 'supports_platform_delivery', 'supports_pickup', 'min_order_amount', 'prep_time_minutes'] as $f) {
            if (array_key_exists($f, $data)) {
                $s->{$f} = is_string($data[$f]) ? trim($data[$f]) : $data[$f];
            }
        }
        foreach (['name', 'description', 'pickup_instructions'] as $f) {
            if (array_key_exists($f, $data)) {
                $s->{$f} = $data[$f] === null ? null : Translations::clean($data[$f]);
            }
        }
        if (isset($data['phone'])) {
            $s->phone = PhoneNumber::normalize($data['phone']);
        }
        if (isset($data['province_code'])) {
            $p = $this->geo->provinceByCode($data['province_code']);
            if (! $p || ! $p->isActive) {
                throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['province_code' => ['PROVINCE_INVALID']]]);
            }
            $s->province_id = $p->id;
        }
        if (isset($data['location'])) {
            $s->setPoint((float) $data['location']['lat'], (float) $data['location']['lng']);
        }
    }
}
