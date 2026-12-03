<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Modules\Catalog\Http\Resources\AttributeResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductAttribute;
use App\Modules\Catalog\Services\CategoryTree;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\TranslatableText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Category administration (`categories.manage`). Categories are never deleted:
 * deactivate them instead, so existing products keep a valid category.
 */
final class CategoryAdminController
{
    public function __construct(private readonly CategoryTree $tree) {}

    /** All categories (flat, including inactive), with all translations. */
    public function index(Request $request): JsonResponse
    {
        $request->merge(['include_translations' => '1']);
        $all = $this->tree->all();

        return response()->json(['data' => array_values(array_map(fn (Category $c) => $this->present($c, $request), $all))]);
    }

    public function show(Request $request, string $category): JsonResponse
    {
        $request->merge(['include_translations' => '1']);
        $c = $this->find($category);

        return response()->json(['data' => $this->present($c, $request) + [
            'attributes' => AttributeResource::collection($c->attributeDefinitions)->toArray($request),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true));
        $c = DB::transaction(function () use ($data) {
            $c = new Category;
            $this->apply($c, $data);
            $this->assertParent($c, $data['parent_uuid'] ?? null);
            $c->save();
            Audit::record('admin.category_created', $c, after: $c->only(['slug', 'parent_id', 'is_active']), actorRole: 'admin');

            return $c;
        });
        $this->tree->forget();

        return response()->json(['data' => $this->present($c->refresh(), $request->merge(['include_translations' => '1']))], 201);
    }

    public function update(Request $request, string $category): JsonResponse
    {
        $c = $this->find($category);
        $data = $request->validate($this->rules(false, $c->id));
        DB::transaction(function () use ($c, $data) {
            $before = $c->only(['slug', 'parent_id', 'is_active', 'commission_bps_default', 'vertical']);
            $this->apply($c, $data);
            if (array_key_exists('parent_uuid', $data)) {
                $this->assertParent($c, $data['parent_uuid']);
            }
            $c->save();
            Audit::record('admin.category_updated', $c, $before, $c->only(array_keys($before)), actorRole: 'admin');
        });
        $this->tree->forget();

        return response()->json(['data' => $this->present($c->refresh(), $request->merge(['include_translations' => '1']))]);
    }

    public function storeAttribute(Request $request, string $category): JsonResponse
    {
        $c = $this->find($category);
        $data = $request->validate($this->attributeRules(true, $c->id));
        $a = DB::transaction(function () use ($c, $data) {
            $a = new ProductAttribute(['category_id' => $c->id]);
            $this->applyAttribute($a, $data);
            $a->save();
            Audit::record('admin.category_attribute_created', $c, after: ['code' => $a->code, 'type' => $a->type], actorRole: 'admin');

            return $a;
        });

        return (new AttributeResource($a))->response()->setStatusCode(201);
    }

    public function updateAttribute(Request $request, string $category, string $attribute): AttributeResource
    {
        $c = $this->find($category);
        $a = $c->attributeDefinitions()->where('uuid', Str::isUuid($attribute) ? $attribute : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
        $data = $request->validate($this->attributeRules(false, $c->id, $a->id) + ['type' => ['prohibited']]);
        if (array_key_exists('options', $data) && in_array($a->type, ['select', 'multiselect'], true) && empty($data['options'])) {
            throw ProblemException::make(422, 'ATTRIBUTE_OPTIONS_REQUIRED');
        }
        DB::transaction(function () use ($c, $a, $data) {
            $this->applyAttribute($a, $data);
            $a->save();
            Audit::record('admin.category_attribute_updated', $c, after: ['code' => $a->code], actorRole: 'admin');
        });

        return new AttributeResource($a->refresh());
    }

    /** Removes a definition. Values already stored on products are kept but no longer shown as filters. */
    public function destroyAttribute(string $category, string $attribute): JsonResponse
    {
        $c = $this->find($category);
        $a = $c->attributeDefinitions()->where('uuid', Str::isUuid($attribute) ? $attribute : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
        DB::transaction(function () use ($c, $a) {
            $a->delete();
            Audit::record('admin.category_attribute_deleted', $c, ['code' => $a->code], actorRole: 'admin');
        });

        return response()->json(null, 204);
    }

    private function present(Category $c, Request $request): array
    {
        $parent = $c->parent_id ? ($this->tree->all()[$c->parent_id] ?? null)?->uuid : null;

        return (new CategoryResource($c))->forAdmin($parent)->toArray($request);
    }

    private function find(string $uuid): Category
    {
        return Category::query()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    /** Enforces max depth and prevents cycles. */
    private function assertParent(Category $c, ?string $parentUuid): void
    {
        if ($parentUuid === null) {
            $c->parent_id = null;

            return;
        }
        $parent = $this->find($parentUuid);
        if ($c->exists && in_array($parent->id, $this->tree->descendantIds($c->id), true)) {
            throw ProblemException::make(422, 'CATEGORY_CYCLE');
        }
        $height = $c->exists ? $this->tree->height($c->id) : 1;
        if ($this->tree->depth($parent->id) + $height > Category::MAX_DEPTH) {
            throw ProblemException::make(422, 'CATEGORY_TOO_DEEP', ['max_depth' => Category::MAX_DEPTH]);
        }
        $c->parent_id = $parent->id;
    }

    private function apply(Category $c, array $data): void
    {
        foreach (['name', 'description'] as $f) {
            if (array_key_exists($f, $data)) {
                $c->{$f} = $data[$f] === null ? null : Translations::clean($data[$f]);
            }
        }
        foreach (['slug', 'icon', 'vertical', 'sort', 'is_active', 'commission_bps_default'] as $f) {
            if (array_key_exists($f, $data)) {
                $c->{$f} = $data[$f];
            }
        }
    }

    private function rules(bool $creating, ?int $ignoreId = null): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'parent_uuid' => ['sometimes', 'nullable', 'uuid'],
            'slug' => [$req, 'string', 'min:2', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($ignoreId)],
            'name' => [$req, new TranslatableText(80, 2)],
            'description' => ['sometimes', 'nullable', new TranslatableText(1000)],
            'icon' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'vertical' => ['sometimes', Rule::in(Category::VERTICALS)],
            'sort' => ['sometimes', 'integer', 'between:0,100000'],
            'is_active' => ['sometimes', 'boolean'],
            'commission_bps_default' => ['sometimes', 'nullable', 'integer', 'between:0,10000'],
        ];
    }

    private function attributeRules(bool $creating, int $categoryId, ?int $ignoreId = null): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'code' => [$req, 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('product_attributes', 'code')->where('category_id', $categoryId)->ignore($ignoreId)],
            'name' => [$req, new TranslatableText(80)],
            'type' => [$req, Rule::in(ProductAttribute::TYPES)],
            'options' => ['required_if:type,select,multiselect', 'nullable', 'array', 'max:200'],
            'options.*.value' => ['required', 'string', 'max:60', 'distinct'],
            'options.*.label' => ['required', new TranslatableText(80)],
            'unit' => ['sometimes', 'nullable', 'string', 'max:16'],
            'is_filterable' => ['sometimes', 'boolean'],
            'is_required' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'integer', 'between:0,100000'],
        ];
    }

    private function applyAttribute(ProductAttribute $a, array $data): void
    {
        foreach (['code', 'type', 'unit', 'is_filterable', 'is_required', 'sort'] as $f) {
            if (array_key_exists($f, $data)) {
                $a->{$f} = $data[$f];
            }
        }
        if (array_key_exists('name', $data)) {
            $a->name = Translations::clean($data['name']);
        }
        if (array_key_exists('options', $data)) {
            $type = $data['type'] ?? $a->type;
            $a->options = in_array($type, ['select', 'multiselect'], true)
                ? array_map(fn ($o) => ['value' => $o['value'], 'label' => Translations::clean($o['label'])], $data['options'] ?? [])
                : null;
        }
    }
}
