<?php

namespace App\Modules\Ratings\Services;

/**
 * Refuses phone numbers, links and e-mail addresses in rating comments and replies
 * (RATING_SYSTEM.md §A2): ratings are not a place to advertise or to leak contacts.
 */
final class ContactFilter
{
    public static function hasContact(?string $text): bool
    {
        if ($text === null || $text === '') {
            return false;
        }
        // Pashto/Dari and Arabic digits count as digits.
        $t = strtr($text, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        // Seven or more digits, allowing spaces, dashes, dots and a leading + between them.
        if (preg_match('/\+?\d(?:[\s\-.()]*\d){6,}/u', $t)) {
            return true;
        }
        if (preg_match('~https?://|www\.|\b[\w-]+\.(?:com|net|org|af|io|me|info|biz|link|ly)\b~iu', $t)) {
            return true;
        }

        return (bool) preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/u', $t);
    }
}
