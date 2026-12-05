<?php

namespace App\Modules\Orders\Services;

/**
 * Six-digit pickup code per vendor order. It is derived from the app key (HMAC), so it is
 * never stored in plain text yet the customer can always see it; the vendor order keeps
 * only a keyed hash for verification.
 */
final class PickupCodes
{
    public static function for(string $vendorOrderUuid): string
    {
        $mac = hash_hmac('sha256', 'pickup:'.$vendorOrderUuid, (string) config('app.key'), true);
        $n = unpack('N', substr($mac, 0, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($n % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    public static function hash(string $vendorOrderUuid, string $code): string
    {
        return hash_hmac('sha256', $code, 'pickup-hash:'.$vendorOrderUuid);
    }

    public static function matches(string $vendorOrderUuid, string $hash, string $code): bool
    {
        return hash_equals($hash, self::hash($vendorOrderUuid, $code));
    }
}
