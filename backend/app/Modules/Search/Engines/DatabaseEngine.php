<?php

namespace App\Modules\Search\Engines;

use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL full-text fallback (no external service). Queries the live `search_offers`
 * view, so indexing calls are no-ops. Limitation: price filters and price sorting use the
 * base price, not discounted prices (the Meilisearch driver uses the current price).
 */
final class DatabaseEngine implements SearchEngine
{
    public function upsert(array $documents): void {}

    public function delete(array $offerUuids): void {}

    public function rebuild(iterable $chunks): int
    {
        return 0;
    }

    public function configure(): void {}

    public function search(SearchQuery $q): SearchResult
    {
        $where = ['is_visible'];
        $bind = [];
        $rank = '0';
        $tsquery = self::tsquery($q->text);
        if ($tsquery !== null) {
            $where[] = "search_tsv @@ to_tsquery('simple', ?)";
            $bind[] = $tsquery;
            $rank = "ts_rank(search_tsv, to_tsquery('simple', ".DB::getPdo()->quote($tsquery).'))';
        }
        if ($q->categoryIds !== null) {
            $where[] = 'category_id = ANY(?::int[])';
            $bind[] = '{'.implode(',', array_map('intval', $q->categoryIds ?: [0])).'}';
        }
        foreach ([['province_code', $q->provinceCode], ['store_uuid', $q->storeUuid], ['condition', $q->condition]] as [$col, $val]) {
            if ($val !== null) {
                $where[] = "$col = ?";
                $bind[] = $val;
            }
        }
        if ($q->minPrice !== null) {
            $where[] = 'price_amount >= ?';
            $bind[] = $q->minPrice;
        }
        if ($q->maxPrice !== null) {
            $where[] = 'price_amount <= ?';
            $bind[] = $q->maxPrice;
        }
        if ($q->inStock !== null) {
            $where[] = $q->inStock ? 'in_stock' : 'NOT in_stock';
        }
        foreach (VerticalConditions::of($q->vertical) as [, $column, $op, $value]) {
            $where[] = "$column $op ?";
            $bind[] = $value;
        }
        $order = match ($q->sort) {
            'price_asc' => 'price_amount ASC, offer_id',
            'price_desc' => 'price_amount DESC, offer_id',
            'newest' => 'approved_at DESC, offer_id',
            default => 'rank DESC, in_stock DESC, price_amount ASC, offer_id',
        };
        $sql = 'WITH hits AS (
                  SELECT DISTINCT ON (store_id, product_id) offer_uuid, offer_id, price_amount, in_stock, approved_at, '.$rank.' AS rank
                    FROM search_offers WHERE '.implode(' AND ', $where).'
                   ORDER BY store_id, product_id, in_stock DESC, price_amount, offer_id)
                SELECT offer_uuid, count(*) OVER () AS total FROM hits ORDER BY '.$order.' LIMIT ? OFFSET ?';
        $rows = DB::select($sql, [...$bind, $q->perPage, ($q->page - 1) * $q->perPage]);
        $total = $rows[0]->total ?? ($q->page > 1 ? (int) DB::selectOne('WITH hits AS (SELECT DISTINCT store_id, product_id FROM search_offers WHERE '.implode(' AND ', $where).') SELECT count(*) AS c FROM hits', $bind)->c : 0);

        return new SearchResult(array_map(fn ($r) => $r->offer_uuid, $rows), (int) $total);
    }

    /** "red sho" → 'red:* & sho:*' (prefix match on every word; punctuation dropped). */
    public static function tsquery(string $text): ?string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_slice($words, 0, 8);

        return $words === [] ? null : implode(' & ', array_map(fn ($w) => $w.':*', $words));
    }
}
