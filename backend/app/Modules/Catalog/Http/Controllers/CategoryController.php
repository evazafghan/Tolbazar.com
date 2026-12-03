<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\AttributeResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryTree;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CategoryController
{
    public function __construct(private readonly CategoryTree $tree) {}

    /**
     * Active category tree, for browsing and for vendor product forms.
     *
     * @unauthenticated
     */
    public function index(Request $request): JsonResponse
    {
        $map = function (array $nodes) use (&$map, $request): array {
            return array_map(fn ($n) => (new CategoryResource($n['category']))->toArray($request) + ['children' => $map($n['children'])], $nodes);
        };

        return $this->cached($request, ['data' => $map($this->tree->activeTree())]);
    }

    /**
     * One active category with its breadcrumb and attribute definitions (inherited from ancestors).
     *
     * @unauthenticated
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $c = Category::query()->where('slug', strtolower($slug))->first();
        if ($c === null || ! $this->tree->isUsable($c->id)) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        $children = array_values(array_filter($this->tree->all(), fn (Category $x) => $x->parent_id === $c->id && $x->is_active));

        return $this->cached($request, ['data' => (new CategoryResource($c))->toArray($request) + [
            'path' => array_map(fn (Category $x) => ['uuid' => $x->uuid, 'slug' => $x->slug, 'name' => (new CategoryResource($x))->toArray($request)['name']], $this->tree->path($c->id)),
            'children' => CategoryResource::collection($children)->toArray($request),
            'attributes' => AttributeResource::collection($this->tree->attributesFor($c->id)->values())->toArray($request),
        ]]);
    }

    private function cached(Request $request, array $body): JsonResponse
    {
        $response = response()->json($body)->setPublic()->setMaxAge(300);
        $response->setEtag(hash('xxh128', $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
