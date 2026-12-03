<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Http\Resources\AddressResource;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserAddress;
use App\Modules\Identity\Rules\AfghanMobile;
use App\Modules\Identity\Services\PhoneNumber;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Customer delivery addresses. Every lookup is scoped to the signed-in user, so another
 * user's address uuid returns 404 (never 403), and existence is not revealed.
 */
final class AddressController
{
    private const MAX_ADDRESSES = 20;

    // Afghanistan bounding box (WGS84), with a small margin.
    private const LAT = [29.3, 38.6];

    private const LNG = [60.4, 75.0];

    public function __construct(private readonly GeoDirectory $geo) {}

    /** List my addresses (default first). */
    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection(
            $request->user()->addresses()->orderByDesc('is_default')->orderByDesc('id')->get()
        );
    }

    /** One of my addresses. */
    public function show(Request $request, string $address): AddressResource
    {
        return new AddressResource($this->find($request->user(), $address));
    }

    /** Add an address. The first address becomes the default. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true));
        /** @var User $user */
        $user = $request->user();

        $address = DB::transaction(function () use ($user, $data) {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first(); // serialize per user
            $count = $user->addresses()->count();
            if ($count >= self::MAX_ADDRESSES) {
                throw ProblemException::make(422, 'ADDRESS_LIMIT_REACHED', ['limit' => self::MAX_ADDRESSES]);
            }
            $makeDefault = $count === 0 || ($data['is_default'] ?? false);
            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $a = new UserAddress;
            $this->apply($a, $data);
            $a->user_id = $user->id;
            $a->is_default = $makeDefault;
            $a->save();

            return $a;
        });

        return (new AddressResource($this->find($user, $address->uuid)))->response()->setStatusCode(201);
    }

    /** Edit an address (partial update). */
    public function update(Request $request, string $address): AddressResource
    {
        $data = $request->validate($this->rules(false));
        /** @var User $user */
        $user = $request->user();
        $a = $this->find($user, $address);

        DB::transaction(function () use ($user, $a, $data) {
            if (($data['is_default'] ?? null) === true) {
                $user->addresses()->whereKeyNot($a->id)->update(['is_default' => false]);
                $a->is_default = true;
            }
            $this->apply($a, $data);
            $a->save();
        });

        return new AddressResource($this->find($user, $address));
    }

    /** Delete an address. If it was the default, the newest remaining one becomes default. */
    public function destroy(Request $request, string $address): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $a = $this->find($user, $address);

        DB::transaction(function () use ($user, $a) {
            $a->delete();
            if ($a->is_default) {
                $next = $user->addresses()->orderByDesc('id')->first();
                $next?->forceFill(['is_default' => true])->save();
            }
        });

        return response()->json(null, 204);
    }

    private function find(User $user, string $uuid): UserAddress
    {
        return $user->addresses()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->firstOrFail();
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'label' => ['sometimes', 'nullable', 'string', 'max:40'],
            'recipient_name' => [$req, 'string', 'min:2', 'max:120'],
            'recipient_phone' => [$req, 'string', 'max:32', new AfghanMobile],
            'province_code' => [$req, 'string', 'max:8'],
            'landmark' => [$req, 'string', 'min:3', 'max:500'],
            'address_line' => ['sometimes', 'nullable', 'string', 'max:500'],
            'location' => [$req, 'array:lat,lng'],
            'location.lat' => [$creating ? 'required' : 'required_with:location', 'numeric', 'between:'.implode(',', self::LAT)],
            'location.lng' => [$creating ? 'required' : 'required_with:location', 'numeric', 'between:'.implode(',', self::LNG)],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    private function apply(UserAddress $a, array $data): void
    {
        if (isset($data['province_code'])) {
            $province = $this->geo->provinceByCode($data['province_code']);
            if ($province === null || ! $province->isActive) {
                throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['province_code' => ['PROVINCE_INVALID']]]);
            }
            $a->province_id = $province->id;
        }
        foreach (['label', 'recipient_name', 'landmark', 'address_line'] as $f) {
            if (array_key_exists($f, $data)) {
                $a->{$f} = is_string($data[$f]) ? trim($data[$f]) : $data[$f];
            }
        }
        if (isset($data['recipient_phone'])) {
            $a->recipient_phone = PhoneNumber::normalize($data['recipient_phone']);
        }
        if (isset($data['location'])) {
            $a->setPoint((float) $data['location']['lat'], (float) $data['location']['lng']);
        }
    }
}
