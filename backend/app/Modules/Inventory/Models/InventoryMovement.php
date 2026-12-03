<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

/** Append-only stock ledger row; inserting it updates inventories.on_hand (DB trigger). */
final class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = ['receive', 'adjust', 'sale', 'return', 'transfer_in', 'transfer_out', 'damage'];

    protected $guarded = ['id', 'on_hand_after'];

    protected $hidden = ['id', 'store_product_id', 'actor_id'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'on_hand_after' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
