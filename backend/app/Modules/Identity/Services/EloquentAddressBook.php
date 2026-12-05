<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\AddressBook;
use App\Modules\Identity\Contracts\AddressSnapshot;
use App\Modules\Identity\Models\UserAddress;
use Illuminate\Support\Str;

final class EloquentAddressBook implements AddressBook
{
    public function forUser(int $userId, string $addressUuid): ?AddressSnapshot
    {
        if (! Str::isUuid($addressUuid)) {
            return null;
        }
        $a = UserAddress::query()->where('user_id', $userId)->where('uuid', $addressUuid)->first();

        return $a === null ? null : new AddressSnapshot(
            (int) $a->id, $a->uuid, $a->label, $a->recipient_name, $a->recipient_phone,
            (int) $a->province_id, $a->district_id !== null ? (int) $a->district_id : null,
            $a->neighborhood_id !== null ? (int) $a->neighborhood_id : null,
            $a->landmark, $a->address_line, (float) $a->lat, (float) $a->lng,
        );
    }
}
