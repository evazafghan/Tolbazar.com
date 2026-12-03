<?php

namespace App\Modules\Identity\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Delivery address: map pin + landmark (most Afghan addresses have no street number).
 * `location` is geography(Point,4326); read as lat/lng through the global select below.
 */
final class UserAddress extends Model
{
    use HasPublicUuid;

    protected $fillable = ['label', 'recipient_name', 'recipient_phone', 'province_id', 'landmark', 'address_line', 'is_default'];

    protected $hidden = ['id', 'user_id', 'location', 'province_id', 'district_id', 'neighborhood_id'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'lat' => 'float', 'lng' => 'float'];
    }

    protected static function booted(): void
    {
        self::addGlobalScope('coordinates', function (Builder $q) {
            $q->select('user_addresses.*')
                ->selectRaw('ST_Y(user_addresses.location::geometry) AS lat, ST_X(user_addresses.location::geometry) AS lng');
        });
    }

    public function setPoint(float $lat, float $lng): void
    {
        // Values are validated floats; formatted explicitly, never interpolated from raw input.
        $this->attributes['location'] = DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%.7F, %.7F), 4326)::geography', $lng, $lat));
    }
}
