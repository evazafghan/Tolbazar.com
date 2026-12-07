<?php

namespace App\Modules\Delivery\Services;

/**
 * Six-digit customer delivery code per vendor order (DELIVERY_ENGINE.md §3). Derived from the
 * app key, so it is never stored in plain text yet the customer can always see it; the job keeps
 * only a hash keyed with the app key, so a leaked row cannot be brute-forced offline.
 */
final class DeliveryCodes
{
    public static function for(string $vendorOrderUuid): string
    {
        $mac = hash_hmac('sha256', 'delivery:'.$vendorOrderUuid, (string) config('app.key'), true);
        $n = unpack('N', substr($mac, 0, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($n % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    public static function hash(string $vendorOrderUuid, string $code): string
    {
        return hash_hmac('sha256', 'delivery-hash:'.$vendorOrderUuid.':'.$code, (string) config('app.key'));
    }

    public static function matches(string $vendorOrderUuid, string $hash, string $code): bool
    {
        return hash_equals($hash, self::hash($vendorOrderUuid, $code));
    }
}
