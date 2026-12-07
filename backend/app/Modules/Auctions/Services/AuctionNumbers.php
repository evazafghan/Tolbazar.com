<?php

namespace App\Modules\Auctions\Services;

use Illuminate\Support\Facades\DB;

/** Human auction references for phone support: AU-YYMMDD-XXXXXX (date in Kabul time). */
final class AuctionNumbers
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
            $number = 'AU-'.now('Asia/Kabul')->format('ymd').'-'.$suffix;
        } while (DB::table('auctions')->where('number', $number)->exists());

        return $number;
    }
}
