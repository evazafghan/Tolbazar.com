<?php

namespace App\Modules\Vendor\Http\Controllers;

use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Http\Resources\StorefrontResource;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StorefrontController
{
    /**
     * Public storefront. Only active stores of approved businesses are visible;
     * anything else (draft, paused, closed, suspended business) is 404.
     *
     * @unauthenticated
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $store = Store::query()->where('slug', strtolower($slug))->where('status', 'active')
            ->whereHas('business', fn ($q) => $q->where('status', Business::APPROVED))
            ->with(['business', 'hours', 'deliverySettings'])->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        $response = (new StorefrontResource($store))->response()->setPublic()->setMaxAge(60);
        $response->setEtag(hash('xxh128', $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
