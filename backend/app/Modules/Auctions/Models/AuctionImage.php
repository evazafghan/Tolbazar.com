<?php

namespace App\Modules\Auctions\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class AuctionImage extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'auction_id', 'disk', 'path', 'sha256'];

    protected function casts(): array
    {
        return ['variants' => 'array', 'width' => 'integer', 'height' => 'integer', 'sort' => 'integer'];
    }
}
