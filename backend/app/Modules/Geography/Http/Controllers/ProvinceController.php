<?php

namespace App\Modules\Geography\Http\Controllers;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Geography\Contracts\ProvinceData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ProvinceController
{
    /**
     * List active provinces (localized names). Supports conditional GET via ETag.
     *
     * @unauthenticated
     */
    public function index(Request $request, GeoDirectory $geo): JsonResponse
    {
        $data = array_map(fn (ProvinceData $p) => $p->toPublicArray(), $geo->activeProvinces());
        $response = response()->json(['data' => $data])
            ->setPublic()->setMaxAge(3600)
            ->setEtag(hash('xxh128', json_encode($data)));
        $response->isNotModified($request);

        return $response;
    }
}
