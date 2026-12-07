<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverDocument;
use App\Modules\Delivery\Services\DriverDocuments;
use App\Modules\Delivery\Services\DriverPresenter;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Becoming a platform driver, from the customer app (customer token). TolBazar reviews the application. */
final class DriverApplicationController
{
    public const VEHICLES = ['bicycle', 'motorcycle', 'car', 'van', 'rickshaw'];

    public function __construct(private readonly DriverPresenter $presenter, private readonly GeoDirectory $geo) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->presenter->driver($this->mine($request))]);
    }

    /** Apply, or apply again after a rejection. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'province_code' => ['required', 'string', 'max:10'],
            'vehicle_type' => ['required', Rule::in(self::VEHICLES)],
            'plate_number' => ['sometimes', 'nullable', 'string', 'max:20'],
        ]);
        $province = $this->geo->provinceByCode($data['province_code']);
        if ($province === null || ! $province->isActive) {
            throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['province_code' => ['PROVINCE_NOT_FOUND']]]);
        }
        $userId = (int) $request->user()->getAuthIdentifier();

        $driver = DB::transaction(function () use ($userId, $data, $province) {
            $d = Driver::query()->where('user_id', $userId)->lockForUpdate()->first();
            if ($d !== null && $d->status !== 'rejected') {
                throw ProblemException::make(409, 'DRIVER_APPLICATION_EXISTS', ['status' => $d->status]);
            }
            $d ??= new Driver(['user_id' => $userId]);
            $d->forceFill([
                'status' => 'pending', 'province_id' => $province->id, 'vehicle_type' => $data['vehicle_type'],
                'plate_number' => $data['plate_number'] ?? null, 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null,
            ])->save();
            Audit::record('delivery.driver_applied', $d, after: ['vehicle_type' => $d->vehicle_type, 'province' => $province->code]);

            return $d->refresh();
        });

        return response()->json(['data' => $this->presenter->driver($driver)], 201);
    }

    public function uploadDocument(Request $request, DriverDocuments $storage): JsonResponse
    {
        $request->validate([
            'type' => ['required', Rule::in(DriverDocuments::TYPES)],
            'file' => ['required', 'file', 'max:'.DriverDocuments::MAX_KB, 'mimetypes:'.implode(',', DriverDocuments::ALLOWED_MIME)],
        ]);
        $d = $this->mine($request);
        if (! in_array($d->status, ['pending', 'rejected'], true)) {
            throw ProblemException::make(409, 'DRIVER_APPLICATION_CLOSED', ['status' => $d->status]);
        }
        if (DriverDocument::query()->where('driver_id', $d->id)->count() >= DriverDocuments::MAX_PER_DRIVER) {
            throw ProblemException::make(422, 'DOCUMENT_LIMIT_REACHED', ['limit' => DriverDocuments::MAX_PER_DRIVER]);
        }
        $stored = $storage->store($request->file('file'), $d->uuid);
        $doc = DB::transaction(function () use ($d, $stored, $request) {
            $doc = DriverDocument::query()->create($stored + ['driver_id' => $d->id, 'type' => $request->input('type')]);
            Audit::record('delivery.driver_document_uploaded', $d, after: ['document' => $doc->uuid, 'type' => $doc->type, 'sha256' => $doc->sha256]);

            return $doc->refresh();
        });

        return response()->json(['data' => ['uuid' => $doc->uuid, 'type' => $doc->type, 'status' => $doc->status]], 201);
    }

    private function mine(Request $request): Driver
    {
        return Driver::query()->where('user_id', (int) $request->user()->getAuthIdentifier())->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
