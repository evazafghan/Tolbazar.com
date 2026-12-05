<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Shared\Errors\ProblemException;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The only writer of stock. on_hand moves through inventory_movements (DB trigger);
 * reserved moves through reservations. The DB CHECKs are the last line of defence;
 * this class checks first so callers get a clear 409 instead of a constraint error.
 */
final class StockService implements StockLedger
{
    /** Vendor stock change (receive, adjust, damage, return…). Returns the updated inventory. */
    public function move(StoreProduct $offer, string $type, int $qty, ?int $actorId, ?string $reason = null, ?int $expectedVersion = null,
        ?string $referenceType = null, ?string $referenceId = null): Inventory
    {
        $this->assertTransaction();
        $inv = $this->lock($offer->id);
        if ($expectedVersion !== null && $inv->version !== $expectedVersion) {
            throw ProblemException::make(409, 'STOCK_VERSION_CONFLICT', ['version' => $inv->version]);
        }
        if (! $inv->track_stock) {
            throw ProblemException::make(409, 'STOCK_NOT_TRACKED');
        }
        if ($qty === 0) {
            return $inv;
        }
        if ($inv->on_hand + $qty < $inv->reserved) {
            throw ProblemException::make(409, $inv->on_hand + $qty < 0 ? 'STOCK_NEGATIVE' : 'STOCK_BELOW_RESERVED',
                ['on_hand' => $inv->on_hand, 'reserved' => $inv->reserved]);
        }
        $wasInStock = $inv->inStock();
        InventoryMovement::query()->create([
            'store_product_id' => $offer->id, 'type' => $type, 'qty' => $qty, 'actor_id' => $actorId,
            'reason' => $reason, 'reference_type' => $referenceType, 'reference_id' => $referenceId,
        ]);
        $inv->refresh();
        $this->availabilityChanged($offer, $wasInStock, $inv->inStock());

        return $inv;
    }

    /** Sets on_hand to an absolute count (stock-take) via an `adjust` movement. */
    public function setOnHand(StoreProduct $offer, int $target, ?int $actorId, ?string $reason, ?int $expectedVersion = null): Inventory
    {
        $this->assertTransaction();
        $inv = $this->lock($offer->id);

        return $this->move($offer, 'adjust', $target - $inv->on_hand, $actorId, $reason ?? 'stock_take', $expectedVersion);
    }

    public function reserve(array $lines, string $referenceType, string $referenceId, ?DateTimeInterface $expiresAt = null): array
    {
        $this->assertTransaction();
        $expiresAt ??= now()->addMinutes((int) config('tolbazar.inventory.reservation_ttl_minutes'));
        $qtyByOffer = [];
        foreach ($lines as $l) {
            if ($l['qty'] <= 0) {
                throw ProblemException::make(422, 'QUANTITY_INVALID');
            }
            $qtyByOffer[$l['offer_id']] = ($qtyByOffer[$l['offer_id']] ?? 0) + $l['qty'];
        }
        ksort($qtyByOffer);
        $offers = StoreProduct::query()->whereIn('id', array_keys($qtyByOffer))->get()->keyBy('id');
        $locked = [];
        foreach ($qtyByOffer as $offerId => $qty) {
            $offer = $offers[$offerId] ?? null;
            if ($offer === null || ! $offer->is_active) {
                throw ProblemException::make(409, 'OFFER_UNAVAILABLE', ['offer' => $offer?->uuid]);
            }
            $inv = $this->lock($offerId);
            if ($inv->track_stock && $inv->on_hand - $inv->reserved < $qty) {
                throw ProblemException::make(409, 'INSUFFICIENT_STOCK', ['offer' => $offer->uuid, 'available' => max(0, $inv->on_hand - $inv->reserved)]);
            }
            $locked[$offerId] = $inv;
        }

        $uuids = [];
        foreach ($lines as $l) {
            $inv = $locked[$l['offer_id']];
            $wasInStock = $inv->inStock();
            if ($inv->track_stock) {
                DB::table('inventories')->where('store_product_id', $l['offer_id'])
                    ->update(['reserved' => DB::raw('reserved + '.(int) $l['qty']), 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
                $inv->refresh();
            }
            $r = StockReservation::query()->create([
                'store_product_id' => $l['offer_id'], 'qty' => $l['qty'], 'status' => 'active',
                'reference_type' => $referenceType, 'reference_id' => $referenceId, 'expires_at' => $expiresAt,
            ]);
            $this->availabilityChanged($offers[$l['offer_id']], $wasInStock, $inv->inStock());
            $uuids[] = $r->uuid;
        }

        return $uuids;
    }

    public function commit(string $reservationUuid, ?int $actorId = null): void
    {
        $this->assertTransaction();
        $r = $this->lockReservation($reservationUuid);
        if ($r->status === 'committed') {
            return;
        }
        if ($r->status !== 'active') {
            throw ProblemException::make(409, 'RESERVATION_NOT_ACTIVE', ['status' => $r->status]);
        }
        $offer = StoreProduct::query()->findOrFail($r->store_product_id);
        $inv = $this->lock($r->store_product_id);
        $wasInStock = $inv->inStock();
        if ($inv->track_stock) {
            DB::table('inventories')->where('store_product_id', $r->store_product_id)
                ->update(['reserved' => DB::raw('reserved - '.$r->qty), 'updated_at' => now()]);
            InventoryMovement::query()->create([
                'store_product_id' => $r->store_product_id, 'type' => 'sale', 'qty' => -$r->qty, 'actor_id' => $actorId,
                'reference_type' => $r->reference_type, 'reference_id' => $r->reference_id,
            ]);
        }
        $r->forceFill(['status' => 'committed'])->save();
        $this->availabilityChanged($offer, $wasInStock, $inv->refresh()->inStock());
    }

    public function release(string $reservationUuid): void
    {
        $this->assertTransaction();
        $this->giveBack($this->lockReservation($reservationUuid), 'released');
    }

    public function restock(int $offerId, int $qty, string $referenceType, string $referenceId, ?int $actorId = null): void
    {
        $this->assertTransaction();
        if ($qty <= 0) {
            throw ProblemException::make(422, 'QUANTITY_INVALID');
        }
        $offer = StoreProduct::query()->findOrFail($offerId);
        $inv = $this->lock($offerId);
        if (! $inv->track_stock) {
            return;
        }
        $wasInStock = $inv->inStock();
        InventoryMovement::query()->create([
            'store_product_id' => $offerId, 'type' => 'return', 'qty' => $qty, 'actor_id' => $actorId,
            'reference_type' => $referenceType, 'reference_id' => $referenceId,
        ]);
        $this->availabilityChanged($offer, $wasInStock, $inv->refresh()->inStock());
    }

    public function expireDue(?DateTimeInterface $now = null): int
    {
        $now ??= now();
        $count = 0;
        StockReservation::query()->where('status', 'active')->where('expires_at', '<=', $now)
            ->orderBy('id')->select('uuid')->chunk(200, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row, &$count) {
                        $r = $this->lockReservation($row->uuid);
                        if ($r->status === 'active') {
                            $this->giveBack($r, 'expired');
                            $count++;
                        }
                    });
                }
            });

        return $count;
    }

    private function giveBack(StockReservation $r, string $status): void
    {
        if ($r->status !== 'active') {
            return;
        }
        $offer = StoreProduct::query()->findOrFail($r->store_product_id);
        $inv = $this->lock($r->store_product_id);
        $wasInStock = $inv->inStock();
        if ($inv->track_stock) {
            // A reservation made while stock was tracked is always <= reserved.
            DB::table('inventories')->where('store_product_id', $r->store_product_id)
                ->update(['reserved' => DB::raw('GREATEST(reserved - '.$r->qty.', 0)'), 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
        }
        $r->forceFill(['status' => $status])->save();
        $this->availabilityChanged($offer, $wasInStock, $inv->refresh()->inStock());
    }

    private function lock(int $offerId): Inventory
    {
        return Inventory::query()->where('store_product_id', $offerId)->lockForUpdate()->firstOrFail();
    }

    private function lockReservation(string $uuid): StockReservation
    {
        return StockReservation::query()->where('uuid', $uuid)->lockForUpdate()->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function availabilityChanged(StoreProduct $offer, bool $before, bool $after): void
    {
        if ($before !== $after) {
            OfferEvents::changed($offer);
        }
    }

    private function assertTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Stock changes must run inside a database transaction.');
        }
    }
}
