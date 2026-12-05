<?php

namespace App\Modules\Orders\Services;

use App\Modules\Cart\Contracts\CartLines;
use App\Modules\Identity\Contracts\AddressBook;
use App\Modules\Identity\Contracts\AddressSnapshot;
use App\Modules\Orders\Models\CheckoutSession;
use App\Modules\Shared\Errors\ProblemException;

/** Builds a quote from the customer's cart and stores it as a checkout session. */
final class CheckoutService
{
    public function __construct(
        private readonly QuoteBuilder $builder,
        private readonly CartLines $cart,
        private readonly AddressBook $addresses,
    ) {}

    /** @param array<string,string> $choices store uuid => method */
    public function quote(int $userId, ?string $addressUuid, array $choices): array
    {
        $lines = $this->cart->forUser($userId);
        if ($lines === []) {
            throw ProblemException::make(422, 'CART_EMPTY');
        }
        $address = $this->address($userId, $addressUuid);
        $quote = $this->builder->build($lines, $address, $choices);

        $session = CheckoutSession::query()->create([
            'user_id' => $userId,
            'address_id' => $address?->id,
            'address_uuid' => $address?->uuid,
            'fulfillment' => $quote->choices(),
            'lines' => $lines,
            'quote' => $quote->fingerprint(),
            'placeable' => $quote->placeable(),
            'total_amount' => $quote->total(),
            'currency' => $quote->currency,
            'expires_at' => now()->addMinutes((int) config('tolbazar.orders.quote_ttl_minutes')),
        ]);

        return ['quote_id' => $session->uuid, 'expires_at' => $session->expires_at->toIso8601ZuluString()] + QuoteBuilder::present($quote);
    }

    public function address(int $userId, ?string $uuid): ?AddressSnapshot
    {
        if ($uuid === null) {
            return null;
        }

        return $this->addresses->forUser($userId, $uuid) ?? throw ProblemException::make(404, 'ADDRESS_NOT_FOUND');
    }
}
