<?php

namespace App\Modules\Search\Engines;

final readonly class SearchQuery
{
    /**
     * @param  list<int>|null  $categoryIds  match any (category + descendants)
     */
    public function __construct(
        public string $text = '',
        public ?array $categoryIds = null,
        public ?string $provinceCode = null,
        public ?string $storeUuid = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?bool $inStock = null,
        public ?string $condition = null,
        public string $sort = 'relevance',
        public int $page = 1,
        public int $perPage = 24,
    ) {}
}
