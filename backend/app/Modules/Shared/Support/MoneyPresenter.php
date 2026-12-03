<?php

namespace App\Modules\Shared\Support;

use Brick\Money\Money;

/**
 * Money in the API: {"amount": 110000, "currency": "AFN", "formatted": "؋ ۱٬۱۰۰"}.
 * `amount` is in minor units (1 AFN = 100 puls). Never floats (CLAUDE.md rule 9).
 */
final class MoneyPresenter
{
    private const ICU_LOCALES = ['ps' => 'ps_AF', 'fa' => 'fa_AF', 'en' => 'en'];

    /** @return array{amount:int,currency:string,formatted:string}|null */
    public static function present(?int $minor, string $currency = 'AFN'): ?array
    {
        if ($minor === null) {
            return null;
        }
        $money = Money::ofMinor($minor, $currency);

        return [
            'amount' => $minor,
            'currency' => $currency,
            'formatted' => $money->formatToLocale(self::ICU_LOCALES[app()->getLocale()] ?? 'en', hideFractionIfWhole: true),
        ];
    }
}
