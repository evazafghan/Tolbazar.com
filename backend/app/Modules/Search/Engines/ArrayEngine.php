<?php

namespace App\Modules\Search\Engines;

/**
 * TESTS ONLY: in-memory index with simple substring matching. Refused in production.
 */
final class ArrayEngine implements SearchEngine
{
    /** @var array<string,array<string,mixed>> */
    public array $documents = [];

    public function upsert(array $documents): void
    {
        foreach ($documents as $d) {
            $this->documents[$d['id']] = $d;
        }
    }

    public function delete(array $offerUuids): void
    {
        foreach ($offerUuids as $id) {
            unset($this->documents[$id]);
        }
    }

    public function search(SearchQuery $q): SearchResult
    {
        $text = mb_strtolower(trim($q->text));
        $hits = array_filter($this->documents, function (array $d) use ($q, $text) {
            $hay = mb_strtolower(implode(' ', [$d['name_ps'], $d['name_fa'], $d['name_en'], $d['brand'] ?? '']));

            return ($text === '' || collect(preg_split('/\s+/u', $text))->every(fn ($w) => str_contains($hay, $w)))
                && ($q->categoryIds === null || array_intersect($q->categoryIds, $d['category_ids']) !== [])
                && ($q->provinceCode === null || $d['province'] === $q->provinceCode)
                && ($q->storeUuid === null || $d['store_uuid'] === $q->storeUuid)
                && ($q->minPrice === null || $d['price'] >= $q->minPrice)
                && ($q->maxPrice === null || $d['price'] <= $q->maxPrice)
                && ($q->inStock === null || $d['in_stock'] === $q->inStock)
                && ($q->condition === null || $d['condition'] === $q->condition)
                && VerticalConditions::matches($d, VerticalConditions::of($q->vertical));
        });
        usort($hits, fn ($a, $b) => match ($q->sort) {
            'price_asc' => [$a['price'], $a['id']] <=> [$b['price'], $b['id']],
            'price_desc' => [$b['price'], $a['id']] <=> [$a['price'], $b['id']],
            'newest' => [$b['approved_ts'], $a['id']] <=> [$a['approved_ts'], $b['id']],
            default => [$b['in_stock'], $a['price'], $a['id']] <=> [$a['in_stock'], $b['price'], $b['id']],
        });
        // distinct listing: first hit per (store, product)
        $seen = [];
        $distinct = [];
        foreach ($hits as $h) {
            if (! isset($seen[$h['listing_key']])) {
                $seen[$h['listing_key']] = true;
                $distinct[] = $h['id'];
            }
        }

        return new SearchResult(array_slice($distinct, ($q->page - 1) * $q->perPage, $q->perPage), count($distinct));
    }

    public function rebuild(iterable $chunks): int
    {
        $this->documents = [];
        $n = 0;
        foreach ($chunks as $docs) {
            $this->upsert($docs);
            $n += count($docs);
        }

        return $n;
    }

    public function configure(): void {}
}
