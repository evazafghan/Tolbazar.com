<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\ImageResource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Catalog\Services\ProductLocator;
use App\Modules\Catalog\Services\ProductWorkflow;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Media\ImageProcessor;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Product photos. Uploads are re-encoded to WebP (and AVIF where supported) in several
 * sizes; metadata such as GPS is stripped. Adding or removing a photo of an approved
 * product sends it back to review.
 */
final class ProductImageController
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly ProductLocator $locator,
        private readonly ProductWorkflow $workflow,
        private readonly ImageProcessor $images,
    ) {}

    /** Upload a photo (multipart `image`: JPEG, PNG or WebP). */
    public function store(Request $request, string $business, string $product): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $p = $this->locator->product($b, $product);
        $data = $request->validate([
            'image' => ['required', 'file', 'max:'.config('tolbazar.media.max_kb')],
            'variant_uuid' => ['sometimes', 'nullable', 'uuid'],
            'alt' => ['sometimes', 'nullable', new TranslatableText(200)],
            'sort' => ['sometimes', 'integer', 'between:0,1000'],
        ]);
        $this->assertEditable($p);
        $stored = $this->images->store($request->file('image'), 'products/'.$p->uuid);

        try {
            $img = DB::transaction(function () use ($b, $product, $data, $stored, $request) {
                $p = $this->locator->product($b, $product, lock: true);
                if ($p->images()->count() >= config('tolbazar.catalog.max_images_per_product')) {
                    throw ProblemException::make(422, 'IMAGE_LIMIT_REACHED', ['limit' => config('tolbazar.catalog.max_images_per_product')]);
                }
                $img = new ProductImage($stored + [
                    'product_id' => $p->id,
                    'variant_id' => isset($data['variant_uuid']) ? $this->locator->variant($p, $data['variant_uuid'])->id : null,
                    'alt' => isset($data['alt']) ? Translations::clean($data['alt']) : null,
                    'sort' => $data['sort'] ?? (int) $p->images()->max('sort') + 1,
                ]);
                $img->save();
                $this->reviewAgain($p, $request);
                Audit::record('vendor.product_image_added', $p, after: ['image' => $img->uuid]);

                return $img;
            });
        } catch (\Throwable $e) {
            $this->images->delete($stored['disk'], $stored['path']);
            throw $e;
        }
        ImageResource::$variantUuids = $p->variants()->pluck('uuid', 'id')->all();

        return (new ImageResource($img->refresh()))->response()->setStatusCode(201);
    }

    /** Change alt text or order (no new review needed). */
    public function update(Request $request, string $business, string $product, string $image): ImageResource
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $data = $request->validate([
            'alt' => ['sometimes', 'nullable', new TranslatableText(200)],
            'sort' => ['sometimes', 'integer', 'between:0,1000'],
        ]);
        $img = DB::transaction(function () use ($b, $product, $image, $data) {
            $p = $this->locator->product($b, $product, lock: true);
            $img = $this->find($p, $image);
            if (array_key_exists('alt', $data)) {
                $img->alt = $data['alt'] === null ? null : Translations::clean($data['alt']);
            }
            if (array_key_exists('sort', $data)) {
                $img->sort = $data['sort'];
            }
            $img->save();
            if ($p->status === Product::APPROVED) {
                $this->workflow->touched($p);
            }

            return $img;
        });
        ImageResource::$variantUuids = $img->variant_id ? [$img->variant_id => DB::table('product_variants')->where('id', $img->variant_id)->value('uuid')] : [];

        return new ImageResource($img->refresh());
    }

    public function destroy(Request $request, string $business, string $product, string $image): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $img = DB::transaction(function () use ($b, $product, $image, $request) {
            $p = $this->locator->product($b, $product, lock: true);
            $this->assertEditable($p);
            $img = $this->find($p, $image);
            $img->delete();
            $this->reviewAgain($p, $request);
            Audit::record('vendor.product_image_removed', $p, ['image' => $img->uuid]);

            return $img;
        });
        $this->images->delete($img->disk, $img->path);

        return response()->json(null, 204);
    }

    private function reviewAgain(Product $p, Request $request): void
    {
        if ($p->status === Product::APPROVED) {
            $this->workflow->submit($p, $request->user()->getAuthIdentifier(), 'images_changed');
        }
    }

    private function assertEditable(Product $p): void
    {
        if ($p->status === Product::PENDING_REVIEW) {
            throw ProblemException::make(409, 'PRODUCT_UNDER_REVIEW');
        }
    }

    private function find(Product $p, string $uuid): ProductImage
    {
        return $p->images()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
