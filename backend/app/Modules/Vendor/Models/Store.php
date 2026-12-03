<?php

namespace App\Modules\Vendor\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * A branch of a business. `location` is geography(Point,4326), read as lat/lng.
 *
 * @property int $id
 * @property int $business_id
 * @property string $status draft|active|paused|closed
 */
final class Store extends Model
{
    use HasPublicUuid;

    protected $fillable = ['name', 'slug', 'description', 'phone', 'province_id', 'address_text', 'supports_platform_delivery', 'supports_pickup', 'pickup_instructions', 'min_order_amount', 'prep_time_minutes'];

    protected $hidden = ['id', 'business_id', 'province_id', 'district_id', 'location'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'pickup_instructions' => 'array',
            'supports_platform_delivery' => 'boolean',
            'supports_pickup' => 'boolean',
            'min_order_amount' => 'integer',
            'prep_time_minutes' => 'integer',
            'rating_avg' => 'decimal:2',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    protected static function booted(): void
    {
        self::addGlobalScope('coordinates', function (Builder $q) {
            $q->select('stores.*')
                ->selectRaw('ST_Y(stores.location::geometry) AS lat, ST_X(stores.location::geometry) AS lng');
        });
    }

    public function setPoint(float $lat, float $lng): void
    {
        $this->attributes['location'] = DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%.7F, %.7F), 4326)::geography', $lng, $lat));
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function hours(): HasMany
    {
        return $this->hasMany(StoreHour::class)->orderBy('weekday');
    }

    public function deliverySettings(): HasOne
    {
        return $this->hasOne(VendorDeliverySetting::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(StoreStaff::class);
    }

    /** Fulfilment methods a customer could choose right now (pre-checkout view). */
    public function fulfillmentMethods(): array
    {
        $this->loadMissing('deliverySettings');
        $methods = [];
        if ($this->supports_platform_delivery) {
            $methods[] = 'platform_delivery';
        }
        if ($this->deliverySettings?->is_enabled) {
            $methods[] = 'vendor_delivery';
        }
        if ($this->supports_pickup) {
            $methods[] = 'pickup';
        }

        return $methods;
    }
}
