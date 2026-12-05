<?php

namespace App\Modules\Orders\Services;

use App\Modules\Identity\Contracts\AddressSnapshot;

/** Result of QuoteBuilder::build (internal; amounts in minor units). */
final readonly class Quote
{
    public function __construct(
        /** @var list<array<string,mixed>> one per store */
        public array $groups,
        public ?AddressSnapshot $address,
        /** @var list<string> */
        public array $issues,
        public string $currency,
    ) {}

    public function placeable(): bool
    {
        return $this->issues === [];
    }

    public function subtotal(): int
    {
        return array_sum(array_column($this->groups, 'subtotal'));
    }

    public function deliveryFee(): int
    {
        return array_sum(array_column($this->groups, 'fee'));
    }

    public function total(): int
    {
        return $this->subtotal() + $this->deliveryFee();
    }

    public function vendorSavings(): int
    {
        $s = 0;
        foreach ($this->groups as $g) {
            foreach ($g['items'] as $i) {
                $s += $i['issue'] ? 0 : $i['unit_discount'] * $i['qty'];
            }
        }

        return $s;
    }

    /** Store uuid => chosen method. */
    public function choices(): array
    {
        $out = [];
        foreach ($this->groups as $g) {
            $out[$g['store']->uuid] = $g['method'];
        }

        return $out;
    }

    /**
     * What must not change between the quote and placing the order: every line's price and
     * quantity, every store's method and fee.
     */
    public function fingerprint(): array
    {
        return array_map(fn ($g) => [
            'store' => $g['store_id'], 'method' => $g['method'], 'fee' => $g['fee'],
            'items' => array_map(fn ($i) => [$i['offer_id'], $i['qty'], $i['unit_price'], $i['price']], $g['items']),
        ], $this->groups);
    }

    /** Key-order independent JSON (jsonb does not keep object key order). */
    public static function canonical(mixed $value): string
    {
        $sort = function ($v) use (&$sort) {
            if (! is_array($v)) {
                return $v;
            }
            if (! array_is_list($v)) {
                ksort($v);
            }

            return array_map($sort, $v);
        };

        return json_encode($sort($value));
    }

    public function hasStockIssue(): bool
    {
        foreach ($this->groups as $g) {
            foreach ($g['items'] as $i) {
                if (in_array($i['issue'], ['UNAVAILABLE', 'INSUFFICIENT_STOCK'], true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
