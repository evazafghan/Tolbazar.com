<?php

namespace App\Modules\Orders\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** Refund request. Approval and money movement come with the finance ledger (Phase 9). */
final class Refund extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'refundable_id', 'requested_by', 'approved_by', 'journal_entry_id'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
