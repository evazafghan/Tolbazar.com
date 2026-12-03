<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stock of one offer. `on_hand` is maintained by the database from inventory_movements
 * and cannot be written directly (trigger). Use StockLedger.
 *
 * @property int $on_hand
 * @property int $reserved
 * @property bool $track_stock
 * @property int $version
 */
final class Inventory extends Model
{
    public const CREATED_AT = null;

    protected $primaryKey = 'store_product_id';

    public $incrementing = false;

    protected $guarded = ['on_hand', 'reserved', 'version'];

    protected $hidden = ['store_product_id'];

    protected function casts(): array
    {
        return ['on_hand' => 'integer', 'reserved' => 'integer', 'low_stock_threshold' => 'integer', 'track_stock' => 'boolean', 'version' => 'integer'];
    }

    public function available(): ?int
    {
        return $this->track_stock ? $this->on_hand - $this->reserved : null;
    }

    public function inStock(): bool
    {
        return ! $this->track_stock || $this->on_hand - $this->reserved > 0;
    }
}
