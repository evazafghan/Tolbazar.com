<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class Driver extends Model
{
    use HasPublicUuid;

    protected $table = 'drivers';

    protected $guarded = ['id', 'uuid'];

    // Geography columns are written and read with SQL (ST_MakePoint / ST_X, ST_Y).
    protected $hidden = ['id', 'user_id', 'last_location', 'reviewed_by'];

    protected function casts(): array
    {
        return ['max_concurrent_jobs' => 'integer', 'rating_count' => 'integer', 'province_id' => 'integer',
            'last_location_at' => 'datetime', 'last_job_ended_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
