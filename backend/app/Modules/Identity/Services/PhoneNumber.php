<?php

namespace App\Modules\Identity\Services;

/**
 * Normalizes Afghan mobile numbers to E.164 (+937XXXXXXXX).
 * Accepts Eastern Arabic / Persian digits and the usual local formats:
 * 07XXXXXXXX, 7XXXXXXXX, 937XXXXXXXX, 00937XXXXXXXX, +93 7XX XXX XXX.
 */
final class PhoneNumber
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }
        $s = strtr($input, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $s = preg_replace('/[\s\-().\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', $s) ?? '';

        if (! preg_match('/^\+?\d+$/', $s)) {
            return null;
        }

        $cc = (string) config('tolbazar.phone.country_code', '93');
        $digits = ltrim($s, '+');
        if (str_starts_with($s, '+')) {
            if (! str_starts_with($digits, $cc)) {
                return null;
            }
            $national = substr($digits, strlen($cc));
        } elseif (str_starts_with($digits, '00'.$cc)) {
            $national = substr($digits, 2 + strlen($cc));
        } elseif (str_starts_with($digits, $cc) && strlen($digits) === strlen($cc) + 9) {
            $national = substr($digits, strlen($cc));
        } elseif (str_starts_with($digits, '0')) {
            $national = substr($digits, 1);
        } else {
            $national = $digits;
        }

        return preg_match((string) config('tolbazar.phone.national_pattern'), $national) ? '+'.$cc.$national : null;
    }
}
