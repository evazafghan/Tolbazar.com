<?php

namespace App\Modules\Finance\Contracts;

/** The sales commission that applies to one product, snapshotted on the order item. */
final readonly class CommissionRate
{
    public function __construct(public ?int $ruleId, public int $bps) {}

    /** floor(base × bps / 10 000) in minor units. */
    public function of(int $base): int
    {
        return intdiv($base * $this->bps, 10_000);
    }
}
