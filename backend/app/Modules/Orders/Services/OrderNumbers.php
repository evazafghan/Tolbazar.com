<?php

namespace App\Modules\Orders\Services;

use Illuminate\Support\Facades\DB;

/** Human order references for phone support: TB-YYMMDD-XXXXXX (date in Kabul time). */
final class OrderNumbers
{
    /** Crockford-style alphabet: no I, L, O, U (easy to read out on the phone). */
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public static function next(): string
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::ALPHABET[random_int(0, 31)];
            }
            $number = 'TB-'.now('Asia/Kabul')->format('ymd').'-'.$suffix;
        } while (DB::table('orders')->where('number', $number)->exists());

        return $number;
    }
}
