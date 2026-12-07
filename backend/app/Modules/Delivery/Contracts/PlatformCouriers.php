<?php

namespace App\Modules\Delivery\Contracts;

/** TolBazar drivers as Finance needs them (payouts, cash hand-ins, reconciliation). */
interface PlatformCouriers
{
    public function idByUuid(string $uuid): ?int;

    /** @param list<int> $ids @return array<int, array{uuid: string, name: ?string}> */
    public function summaries(array $ids): array;

    /**
     * Cash on delivery collected by TolBazar drivers on jobs delivered during a Kabul calendar day.
     *
     * @return array<string, int> job UUID => cash (minor units)
     */
    public function cashDeliveredOn(string $kabulDate): array;
}
