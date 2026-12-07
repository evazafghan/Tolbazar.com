<?php

namespace App\Modules\Delivery\Http\Controllers;

use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverDocument;
use App\Modules\Delivery\Services\DriverDocuments;
use App\Modules\Delivery\Services\DriverPresenter;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Platform driver review (permission drivers.review). */
final class AdminDriverController
{
    public function __construct(private readonly DriverPresenter $presenter) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected', 'suspended'])],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $page = Driver::query()->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('id')->cursorPaginate((int) $request->input('limit', 20));

        return response()->json([
            'data' => array_map(fn (Driver $d) => $this->presenter->driver($d, true), $page->items()),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(string $driver): JsonResponse
    {
        return response()->json(['data' => $this->presenter->driver($this->find($driver), true)]);
    }

    public function approve(Request $request, string $driver): JsonResponse
    {
        $data = $request->validate(['max_concurrent_jobs' => ['sometimes', 'integer', 'between:1,5'], 'note' => ['sometimes', 'nullable', 'string', 'max:500']]);

        return $this->review($request, $driver, ['pending'], 'approved', $data['note'] ?? null,
            isset($data['max_concurrent_jobs']) ? ['max_concurrent_jobs' => (int) $data['max_concurrent_jobs']] : []);
    }

    public function reject(Request $request, string $driver): JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']]);

        return $this->review($request, $driver, ['pending'], 'rejected', $data['note']);
    }

    public function suspend(Request $request, string $driver): JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']]);

        return $this->review($request, $driver, ['approved'], 'suspended', $data['note'], ['availability' => 'offline']);
    }

    public function reinstate(Request $request, string $driver): JsonResponse
    {
        $data = $request->validate(['note' => ['sometimes', 'nullable', 'string', 'max:500']]);

        return $this->review($request, $driver, ['suspended'], 'approved', $data['note'] ?? null);
    }

    public function reviewDocument(Request $request, string $driver, string $document): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $d = $this->find($driver);
        $doc = DriverDocument::query()->where('driver_id', $d->id)->where('uuid', Str::isUuid($document) ? $document : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
        DB::transaction(function () use ($doc, $d, $data) {
            $before = $doc->status;
            $doc->forceFill(['status' => $data['status']])->save();
            Audit::record('delivery.driver_document_reviewed', $d, before: ['status' => $before], after: ['document' => $doc->uuid, 'status' => $doc->status]);
        });

        return response()->json(['data' => ['uuid' => $doc->uuid, 'type' => $doc->type, 'status' => $doc->status]]);
    }

    public function downloadDocument(string $driver, string $document): StreamedResponse
    {
        $d = $this->find($driver);
        $doc = DriverDocument::query()->where('driver_id', $d->id)->where('uuid', Str::isUuid($document) ? $document : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        return DriverDocuments::stream($doc);
    }

    /** @param list<string> $from */
    private function review(Request $request, string $uuid, array $from, string $to, ?string $note, array $extra = []): JsonResponse
    {
        $d = DB::transaction(function () use ($request, $uuid, $from, $to, $note, $extra) {
            $d = Driver::query()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->lockForUpdate()->first()
                ?? throw ProblemException::make(404, 'NOT_FOUND');
            if (! in_array($d->status, $from, true)) {
                throw ProblemException::make(409, 'TRANSITION_NOT_ALLOWED', ['status' => $d->status, 'to' => $to]);
            }
            $before = $d->status;
            $d->forceFill(['status' => $to, 'review_note' => $note, 'reviewed_by' => $request->user()->getAuthIdentifier(), 'reviewed_at' => now()] + $extra)->save();
            Audit::record('delivery.driver_'.$to, $d, before: ['status' => $before], after: ['status' => $to, 'note' => $note]);

            return $d->refresh();
        });

        return response()->json(['data' => $this->presenter->driver($d, true)]);
    }

    private function find(string $uuid): Driver
    {
        return Driver::query()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
