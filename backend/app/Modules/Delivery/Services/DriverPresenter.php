<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverDocument;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Contracts\UserDirectory;

final class DriverPresenter
{
    public function __construct(private readonly GeoDirectory $geo, private readonly UserDirectory $users) {}

    public function driver(Driver $d, bool $admin = false): array
    {
        $out = [
            'uuid' => $d->uuid,
            'status' => $d->status,
            'availability' => $d->availability,
            'vehicle_type' => $d->vehicle_type,
            'plate_number' => $d->plate_number,
            'province' => $this->geo->provinceById((int) $d->province_id)?->toPublicArray(),
            'max_concurrent_jobs' => $d->max_concurrent_jobs,
            'review_note' => $d->review_note,
            'reviewed_at' => $d->reviewed_at?->toIso8601ZuluString(),
            'created_at' => $d->created_at?->toIso8601ZuluString(),
            'documents' => DriverDocument::query()->where('driver_id', $d->id)->orderBy('id')->get()
                ->map(fn (DriverDocument $doc) => [
                    'uuid' => $doc->uuid, 'type' => $doc->type, 'status' => $doc->status, 'mime_type' => $doc->mime_type,
                    'size_bytes' => $doc->size_bytes, 'created_at' => $doc->created_at?->toIso8601ZuluString(),
                ])->all(),
        ];
        if ($admin) {
            $out['user'] = $this->users->find((int) $d->user_id)?->toPublicArray();
            $out['last_location_at'] = $d->last_location_at?->toIso8601ZuluString();
        }

        return $out;
    }
}
