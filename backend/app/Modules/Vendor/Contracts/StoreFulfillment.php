<?php

namespace App\Modules\Vendor\Contracts;

/** How a store can fulfil an order: methods, fees (from the store's own rules) and pickup details. */
final readonly class StoreFulfillment
{
    public function __construct(
        public int $storeId,
        /** Store active and its business approved: it can take orders. */
        public bool $acceptingOrders,
        public int $prepTimeMinutes,
        /** @var array<string,FulfillmentOption> keyed by method */
        public array $options,
        /** @var array<string,string>|null */
        public ?array $pickupInstructions,
        public string $addressText,
        public string $phone,
        /** The store's location (pickup point for couriers). */
        public ?float $lat = null,
        public ?float $lng = null,
        public int $businessId = 0,
    ) {}

    /** A copy with one method's option replaced (used by the delivery engine for platform delivery). */
    public function withOption(FulfillmentOption $option): self
    {
        return new self($this->storeId, $this->acceptingOrders, $this->prepTimeMinutes,
            [$option->method => $option] + $this->options, $this->pickupInstructions, $this->addressText, $this->phone,
            $this->lat, $this->lng, $this->businessId);
    }

    public function option(string $method): ?FulfillmentOption
    {
        return $this->options[$method] ?? null;
    }

    /** The first available method in the default preference order, or null. */
    public function defaultMethod(): ?string
    {
        foreach (FulfillmentOption::METHODS as $m) {
            if ($this->options[$m]?->available ?? false) {
                return $m;
            }
        }

        return null;
    }
}
