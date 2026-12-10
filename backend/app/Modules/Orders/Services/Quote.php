<?php

namespace App\Modules\Orders\Services;

use App\Modules\Identity\Contracts\AddressSnapshot;
use App\Modules\Stars\Contracts\CouponQuote;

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
        /** A Stars coupon the customer applied (STARS_ENGINE.md §5), with its discount or issue. */
        public ?CouponQuote $coupon = null,
    ) {}

    /**
     * The same quote with a coupon applied: its discount is split over the stores in proportion
     * to their goods subtotals (largest remainder) and never touches delivery fees. A coupon that
     * cannot be used adds its issue, so the quote is not placeable until it is removed.
     */
    public function withCoupon(CouponQuote $c): self
    {
        $groups = $this->groups;
        $amount = $c->issue === null ? min($c->amount, $this->subtotal()) : 0;
        $base = $this->subtotal();
        $shares = [];
        $given = 0;
        foreach ($groups as $k => $g) {
            $exact = $base > 0 ? $amount * $g['subtotal'] / $base : 0;
            $shares[$k] = (int) floor($exact);
            $given += $shares[$k];
            $rest[$k] = $exact - $shares[$k];
        }
        if ($given < $amount) {
            arsort($rest);
            foreach (array_slice(array_keys($rest), 0, $amount - $given) as $k) {
                $shares[$k]++;
            }
        }
        foreach ($groups as $k => $g) {
            $groups[$k]['stars_discount'] = $shares[$k] ?? 0;
            $groups[$k]['total'] = $g['subtotal'] + $g['fee'] - ($shares[$k] ?? 0);
        }
        $issues = $this->issues;
        if ($c->issue !== null) {
            $issues[] = $c->issue;
        }

        return new self($groups, $this->address, array_values(array_unique($issues)), $this->currency, $c);
    }

    /** Coupon discount on goods (paid by TolBazar), 0 without a coupon. */
    public function starsDiscount(): int
    {
        return array_sum(array_map(fn ($g) => $g['stars_discount'] ?? 0, $this->groups));
    }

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
        return $this->subtotal() + $this->deliveryFee() - $this->starsDiscount();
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
     * quantity, every store's method, fee and coupon share.
     */
    public function fingerprint(): array
    {
        return array_map(fn ($g) => [
            'store' => $g['store_id'], 'method' => $g['method'], 'fee' => $g['fee'], 'stars_discount' => $g['stars_discount'] ?? 0,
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
