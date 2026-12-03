<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductAttribute;
use Illuminate\Support\Collection;

/** Read helpers over the (small) category table. */
final class CategoryTree
{
    /** @var array<int,Category>|null */
    private ?array $all = null;

    /** @return array<int,Category> id => category */
    public function all(): array
    {
        return $this->all ??= Category::query()->orderBy('sort')->orderBy('id')->get()->keyBy('id')->all();
    }

    public function forget(): void
    {
        $this->all = null;
    }

    /** Root → … → $id. @return list<Category> */
    public function path(int $id): array
    {
        $all = $this->all();
        $out = [];
        while (isset($all[$id]) && count($out) <= Category::MAX_DEPTH) {
            array_unshift($out, $all[$id]);
            $id = (int) $all[$id]->parent_id;
        }

        return $out;
    }

    /** @return list<int> $id and every descendant id */
    public function descendantIds(int $id): array
    {
        $children = [];
        foreach ($this->all() as $c) {
            if ($c->parent_id) {
                $children[$c->parent_id][] = $c->id;
            }
        }
        $out = [];
        $stack = [$id];
        while ($stack) {
            $cur = array_pop($stack);
            $out[] = $cur;
            array_push($stack, ...($children[$cur] ?? []));
        }

        return $out;
    }

    public function depth(int $id): int
    {
        return count($this->path($id));
    }

    /** Height of the subtree under $id (a leaf has height 1). */
    public function height(int $id): int
    {
        $max = 1;
        foreach ($this->all() as $c) {
            if ($c->parent_id === $id) {
                $max = max($max, 1 + $this->height($c->id));
            }
        }

        return $max;
    }

    /** A category is usable for products when it and all its ancestors are active. */
    public function isUsable(int $id): bool
    {
        $path = $this->path($id);

        return $path !== [] && collect($path)->every(fn (Category $c) => $c->is_active);
    }

    /** Attribute definitions inherited along the path (child overrides parent by code). @return Collection<string,ProductAttribute> */
    public function attributesFor(int $categoryId): Collection
    {
        $ids = array_map(fn (Category $c) => $c->id, $this->path($categoryId));

        return ProductAttribute::query()->whereIn('category_id', $ids)->orderBy('sort')->orderBy('id')->get()
            ->sortBy(fn ($a) => array_search($a->category_id, $ids, true))
            ->keyBy('code');
    }

    /** @return list<array<string,mixed>> nested active tree */
    public function activeTree(): array
    {
        $byParent = [];
        foreach ($this->all() as $c) {
            if ($c->is_active) {
                $byParent[(int) $c->parent_id][] = $c;
            }
        }
        $build = function (int $parent) use (&$build, $byParent): array {
            return array_map(fn (Category $c) => ['category' => $c, 'children' => $build($c->id)], $byParent[$parent] ?? []);
        };

        return $build(0);
    }
}
