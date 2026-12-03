<?php

namespace App\Modules\Shared\Media;

use App\Modules\Shared\Errors\ProblemException;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Public images (product photos, later auction photos).
 *
 * The upload is decoded and re-encoded, so EXIF/GPS metadata never reaches the
 * public disk. Each image gets resized WebP renditions, plus AVIF when the PHP
 * build supports it (`avifSupported()`). The disk is configurable
 * (`filesystems.media_disk`): VPS disk now, S3-compatible later.
 */
final class ImageProcessor
{
    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return array{disk:string,path:string,width:int,height:int,sha256:string,variants:array<string,array<string,string>>}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $cfg = config('tolbazar.media');
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            throw ProblemException::make(422, 'IMAGE_TYPE_NOT_ALLOWED', ['allowed' => self::ALLOWED_MIME]);
        }
        $info = @getimagesize($file->getRealPath());
        if ($info === false) {
            throw ProblemException::make(422, 'IMAGE_UNREADABLE');
        }
        [$w, $h] = $info;
        // Checked before decoding, so a small file cannot expand into a huge bitmap.
        if ($w * $h > $cfg['max_pixels'] || min($w, $h) < $cfg['min_side']) {
            throw ProblemException::make(422, 'IMAGE_DIMENSIONS_INVALID', ['min_side' => $cfg['min_side'], 'max_pixels' => $cfg['max_pixels']]);
        }

        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $img instanceof GdImage) {
            throw ProblemException::make(422, 'IMAGE_UNREADABLE');
        }
        $img = $this->orient($img, $mime, $file->getRealPath());
        $w = imagesx($img);
        $h = imagesy($img);

        $disk = (string) config('filesystems.media_disk', 'media');
        $base = trim($directory, '/').'/'.Str::uuid7();
        $formats = ['webp' => fn (GdImage $i, $q) => imagewebp($i, null, $q)];
        if (self::avifSupported()) {
            $formats['avif'] = fn (GdImage $i, $q) => imageavif($i, null, $q);
        }

        $variants = [];
        $written = [];
        try {
            foreach ($cfg['sizes'] as $name => $max) {
                $scaled = $this->fit($img, (int) $max);
                foreach ($formats as $ext => $encode) {
                    ob_start();
                    $encode($scaled, (int) $cfg['quality'][$ext]);
                    $bytes = (string) ob_get_clean();
                    $path = "{$base}/{$name}.{$ext}";
                    Storage::disk($disk)->put($path, $bytes, ['visibility' => 'public']);
                    $written[] = $path;
                    $variants[$name][$ext] = $path;
                }
                if ($scaled !== $img) {
                    imagedestroy($scaled);
                }
            }
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($written);
            throw $e;
        } finally {
            imagedestroy($img);
        }

        return [
            'disk' => $disk, 'path' => $base, 'width' => $w, 'height' => $h,
            'sha256' => hash_file('sha256', $file->getRealPath()), 'variants' => $variants,
        ];
    }

    /** @param array<string,array<string,string>> $variants */
    public static function urls(string $disk, array $variants): array
    {
        $out = [];
        foreach ($variants as $size => $formats) {
            foreach ($formats as $ext => $path) {
                $out[$size][$ext] = Storage::disk($disk)->url($path);
            }
        }

        return $out;
    }

    public function delete(string $disk, string $path): void
    {
        Storage::disk($disk)->deleteDirectory($path);
    }

    public static function avifSupported(): bool
    {
        return function_exists('imageavif') && (gd_info()['AVIF Support'] ?? false);
    }

    private function fit(GdImage $img, int $max): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) <= $max) {
            return $img;
        }
        $ratio = $max / max($w, $h);
        $out = imagescale($img, max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)), IMG_BICUBIC);

        return $out instanceof GdImage ? $out : $img;
    }

    /** Applies the JPEG EXIF orientation, since metadata is dropped on re-encode. */
    private function orient(GdImage $img, string $mime, string $path): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $rotated = match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
        if ($rotated instanceof GdImage && $rotated !== $img) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }
}
