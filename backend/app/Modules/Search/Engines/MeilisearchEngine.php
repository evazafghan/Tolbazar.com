<?php

namespace App\Modules\Search\Engines;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Meilisearch (self-hosted in the Compose stack). Writes are asynchronous Meilisearch
 * tasks; a full rebuild fills a temporary index and swaps it in atomically.
 */
final class MeilisearchEngine implements SearchEngine
{
    public const SETTINGS = [
        'searchableAttributes' => ['name_ps', 'name_fa', 'name_en', 'brand', 'category_names'],
        'filterableAttributes' => ['category_ids', 'province', 'store_uuid', 'price', 'in_stock', 'condition',
            'vertical', 'make', 'year', 'fuel', 'transmission', 'purpose', 'property_type', 'rooms', 'area_m2'],
        'sortableAttributes' => ['price', 'approved_ts'],
        'distinctAttribute' => 'listing_key',
        'rankingRules' => ['words', 'typo', 'proximity', 'attribute', 'sort', 'exactness', 'in_stock_rank:desc'],
        'pagination' => ['maxTotalHits' => 5000],
    ];

    public function __construct(private readonly string $index) {}

    public function upsert(array $documents): void
    {
        if ($documents !== []) {
            $this->ok($this->http()->post("/indexes/{$this->index}/documents?primaryKey=id", $documents), 'upsert');
        }
    }

    public function delete(array $offerUuids): void
    {
        if ($offerUuids !== []) {
            $this->ok($this->http()->post("/indexes/{$this->index}/documents/delete-batch", array_values($offerUuids)), 'delete');
        }
    }

    public function search(SearchQuery $q): SearchResult
    {
        $filter = [];
        if ($q->categoryIds !== null) {
            $filter[] = 'category_ids IN ['.implode(',', array_map('intval', $q->categoryIds ?: [0])).']';
        }
        foreach (['province' => $q->provinceCode, 'store_uuid' => $q->storeUuid, 'condition' => $q->condition] as $attr => $val) {
            if ($val !== null) {
                $filter[] = $attr.' = '.json_encode($val);
            }
        }
        if ($q->minPrice !== null) {
            $filter[] = 'price >= '.$q->minPrice;
        }
        if ($q->maxPrice !== null) {
            $filter[] = 'price <= '.$q->maxPrice;
        }
        if ($q->inStock !== null) {
            $filter[] = 'in_stock = '.($q->inStock ? 'true' : 'false');
        }
        foreach (VerticalConditions::of($q->vertical) as [$field, , $op, $value]) {
            $filter[] = $field.' '.$op.' '.json_encode($value);
        }
        $body = [
            'q' => $q->text,
            'filter' => $filter,
            'page' => $q->page,
            'hitsPerPage' => $q->perPage,
            'attributesToRetrieve' => ['id'],
        ];
        $sort = match ($q->sort) {
            'price_asc' => ['price:asc'], 'price_desc' => ['price:desc'], 'newest' => ['approved_ts:desc'], default => null,
        };
        if ($sort) {
            $body['sort'] = $sort;
        }
        $res = $this->ok($this->http()->post("/indexes/{$this->index}/search", $body), 'search')->json();

        return new SearchResult(array_map(fn ($h) => $h['id'], $res['hits'] ?? []), (int) ($res['totalHits'] ?? 0));
    }

    public function configure(): void
    {
        $this->configureIndex($this->index);
    }

    public function rebuild(iterable $chunks): int
    {
        $tmp = $this->index.'_rebuild';
        // Leftover from an interrupted rebuild. Deleting is asynchronous (and its task fails
        // if the index is missing), so only delete an existing one and wait for it.
        if ($this->http()->get("/indexes/{$tmp}")->successful()) {
            $this->waitFor((int) $this->ok($this->http()->delete("/indexes/{$tmp}"), 'delete index')->json('taskUid'));
        }
        $this->configureIndex($tmp);
        $n = 0;
        $last = null;
        foreach ($chunks as $docs) {
            if ($docs !== []) {
                $last = $this->ok($this->http()->post("/indexes/{$tmp}/documents?primaryKey=id", $docs), 'rebuild')->json('taskUid');
                $n += count($docs);
            }
        }
        if ($last !== null) {
            $this->waitFor((int) $last);
        }
        $this->configureIndex($this->index);
        $this->waitFor((int) $this->ok($this->http()->post('/swap-indexes', [['indexes' => [$this->index, $tmp]]]), 'swap')->json('taskUid'));
        $this->http()->delete("/indexes/{$tmp}");

        return $n;
    }

    /** Waits for a task (used by rebuild and integration tests). */
    public function waitFor(int $taskUid, int $timeoutMs = 30000): array
    {
        $deadline = microtime(true) + $timeoutMs / 1000;
        do {
            $task = $this->http()->get("/tasks/{$taskUid}")->json();
            if (in_array($task['status'] ?? null, ['succeeded', 'failed', 'canceled'], true)) {
                if ($task['status'] !== 'succeeded') {
                    throw new RuntimeException('Meilisearch task '.$taskUid.' '.$task['status'].': '.json_encode($task['error'] ?? null));
                }

                return $task;
            }
            usleep(50_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException("Meilisearch task {$taskUid} timed out");
    }

    public function lastTaskUid(): ?int
    {
        return $this->http()->get('/tasks', ['limit' => 1])->json('results.0.uid');
    }

    private function configureIndex(string $uid): void
    {
        // Index creation is asynchronous: the task itself fails if the index exists, so only
        // create a missing one. (Tasks run in order, so a pending delete is processed first.)
        if ($this->http()->get("/indexes/{$uid}")->status() === 404) {
            $this->waitFor((int) $this->ok($this->http()->post('/indexes', ['uid' => $uid, 'primaryKey' => 'id']), 'create index')->json('taskUid'));
        }
        $this->waitFor((int) $this->ok($this->http()->patch("/indexes/{$uid}/settings", self::SETTINGS), 'settings')->json('taskUid'));
    }

    private function http(): PendingRequest
    {
        $cfg = config('tolbazar.search.meilisearch');
        $req = Http::baseUrl(rtrim($cfg['host'], '/'))->timeout($cfg['timeout'])->acceptJson()->asJson();

        return $cfg['key'] ? $req->withToken($cfg['key']) : $req;
    }

    private function ok($response, string $op)
    {
        if (! $response->successful()) {
            throw new RuntimeException("Meilisearch {$op} failed: HTTP {$response->status()} ".mb_substr($response->body(), 0, 500));
        }

        return $response;
    }
}
