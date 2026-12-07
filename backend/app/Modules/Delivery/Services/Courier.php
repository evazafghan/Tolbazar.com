<?php

namespace App\Modules\Delivery\Services;

/**
 * The signed-in user of the Driver app. A person can be a platform driver (`drivers`) and/or a
 * driver of one or more businesses (`vendor_drivers`); the two are never merged (CLAUDE.md rule 7).
 */
final readonly class Courier
{
    public function __construct(
        public int $userId,
        /** drivers row, any status, or null */
        public ?object $driver,
        /** @var list<object> active vendor_drivers rows */
        public array $vendorDrivers,
    ) {}

    public function isApprovedDriver(): bool
    {
        return $this->driver !== null && $this->driver->status === 'approved';
    }

    /** @return list<int> */
    public function vendorDriverIds(): array
    {
        return array_map(fn ($v) => (int) $v->id, $this->vendorDrivers);
    }

    /** SQL condition (with bindings) for "the active assignment is mine". */
    public function assignmentClause(string $alias = 'a'): array
    {
        $parts = [];
        $bind = [];
        if ($this->isApprovedDriver() || ($this->driver !== null && $this->driver->status === 'suspended')) {
            $parts[] = "$alias.driver_id = ?";
            $bind[] = (int) $this->driver->id;
        }
        if ($this->vendorDrivers !== []) {
            $parts[] = "$alias.vendor_driver_id IN (".implode(',', array_fill(0, count($this->vendorDrivers), '?')).')';
            array_push($bind, ...$this->vendorDriverIds());
        }

        return [$parts === [] ? 'false' : '('.implode(' OR ', $parts).')', $bind];
    }
}
