<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Http\Resources\DocumentResource;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessDocument;
use App\Modules\Vendor\Services\DocumentStorage;
use App\Modules\Vendor\Services\VendorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Verification documents (business licence, tax certificate, ID). Stored privately. */
final class DocumentController
{
    private const MAX_DOCUMENTS = 20;

    public function __construct(private readonly VendorAccess $access) {}

    public function index(Request $request, string $business): AnonymousResourceCollection
    {
        [$b] = $this->access->business($request, $business, 'documents.view');

        return DocumentResource::collection($b->documents()->orderBy('id')->get());
    }

    /** Upload a document (multipart: `type`, `file`; PDF/JPEG/PNG/WebP, max 10 MB). */
    public function store(Request $request, string $business, DocumentStorage $storage): JsonResponse
    {
        [$b] = $this->access->business($request, $business, 'documents.manage');
        $request->validate([
            'type' => ['required', Rule::in(['business_licence', 'tax_certificate', 'national_id', 'other'])],
            'file' => ['required', 'file', 'max:'.DocumentStorage::MAX_KB, 'mimetypes:'.implode(',', DocumentStorage::ALLOWED_MIME)],
        ]);
        if ($b->status === Business::SUSPENDED) {
            throw ProblemException::make(409, 'BUSINESS_SUSPENDED');
        }
        if ($b->documents()->count() >= self::MAX_DOCUMENTS) {
            throw ProblemException::make(422, 'DOCUMENT_LIMIT_REACHED', ['limit' => self::MAX_DOCUMENTS]);
        }

        $stored = $storage->store($request->file('file'), $b->uuid);
        $doc = DB::transaction(function () use ($b, $stored, $request) {
            $doc = BusinessDocument::query()->create($stored + [
                'business_id' => $b->id,
                'type' => $request->input('type'),
                'uploaded_by' => $request->user()->getAuthIdentifier(),
            ]);
            $doc->refresh();
            Audit::record('vendor.document_uploaded', $b, after: ['document' => $doc->uuid, 'type' => $doc->type, 'sha256' => $doc->sha256]);

            return $doc;
        });

        return (new DocumentResource($doc))->response()->setStatusCode(201);
    }

    /** Download my business's document (owner/manager). */
    public function download(Request $request, string $business, string $document): StreamedResponse
    {
        [$b] = $this->access->business($request, $business, 'documents.view');
        $doc = $b->documents()->where('uuid', Str::isUuid($document) ? $document : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        return self::stream($doc);
    }

    public static function stream(BusinessDocument $doc): StreamedResponse
    {
        return Storage::disk($doc->disk)->download($doc->path, $doc->original_name ?: basename($doc->path), [
            'Content-Type' => $doc->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
