<?php

namespace App\Modules\Delivery\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Private storage for driver documents (same private disk as business documents; never public). */
final class DriverDocuments
{
    public const ALLOWED_MIME = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    public const MAX_KB = 10240;

    public const MAX_PER_DRIVER = 12;

    public const TYPES = ['national_id', 'licence', 'vehicle_registration', 'photo'];

    /** @return array{disk:string,path:string,mime_type:string,size_bytes:int,sha256:string,original_name:string} */
    public function store(UploadedFile $file, string $driverUuid): array
    {
        $disk = (string) config('filesystems.documents_disk', 'documents');
        $mime = (string) $file->getMimeType(); // from the content, not the client
        $ext = match ($mime) {
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        };

        return [
            'disk' => $disk,
            'path' => Storage::disk($disk)->putFileAs('drivers/'.$driverUuid, $file, Str::uuid7().'.'.$ext),
            'mime_type' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
        ];
    }

    public static function stream(object $doc): StreamedResponse
    {
        return Storage::disk($doc->disk)->download($doc->path, $doc->original_name ?: basename($doc->path), [
            'Content-Type' => $doc->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
