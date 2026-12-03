<?php

namespace App\Modules\Vendor\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Private storage for verification documents (never publicly reachable).
 * Disk is configurable: local private disk now, S3-compatible bucket from Phase 5.
 */
final class DocumentStorage
{
    public const ALLOWED_MIME = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    public const MAX_KB = 10240;

    /** @return array{disk:string,path:string,mime_type:string,size_bytes:int,sha256:string,original_name:string} */
    public function store(UploadedFile $file, string $businessUuid): array
    {
        $disk = (string) config('filesystems.documents_disk', 'documents');
        // MIME from file content (finfo), not from the client-supplied type or extension.
        $mime = (string) $file->getMimeType();
        $ext = match ($mime) {
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        };
        $path = Storage::disk($disk)->putFileAs('businesses/'.$businessUuid, $file, Str::uuid7().'.'.$ext);

        return [
            'disk' => $disk,
            'path' => $path,
            'mime_type' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
        ];
    }
}
