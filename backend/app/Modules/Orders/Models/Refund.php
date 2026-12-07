<?php

namespace App\Modules\Orders\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** Refund request; decided by finance staff (Services\RefundDecisions), money posted by Finance. */
final class Refund extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'refundable_id', 'requested_by', 'approved_by', 'journal_entry_id', 'first_approved_by', 'paid_by', 'rejected_by'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
