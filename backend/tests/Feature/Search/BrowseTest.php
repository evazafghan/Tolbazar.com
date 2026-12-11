<?php

use App\Modules\Search\Engines\DatabaseEngine;
use App\Modules\Search\Engines\MeilisearchEngine;
use App\Modules\Search\Engines\SearchEngine;
use App\Modules\Search\Services\OfferIndexer;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Vendor\Models\Business;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    [$this->b, , $this->token] = makeBusiness('approved');
    $this->store = makeStore($this->b);
    $this->phone = makeOffer($this->store, makeProduct($this->b, name: ['ps' => 'سمارټ فون', 'en' => 'Smart phone']), price: 30000);
    $this->shirt = makeOffer($this->store, makeProduct($this->b, categorySlug: 'fashion', name: ['en' => 'Cotton shirt']), price: 5000, stock: 0);
    dispatchOutbox();
});

function hits(string $query = ''): array
{
    return array_column(test()->getJson('/api/v1/products'.$query, ['Accept-Language' => 'en'])->assertOk()->json('data'), 'offer_uuid');
}

it('filters, sorts and paginates listings', function () {
    expect(hits())->toHaveCount(2)
        ->and(hits('?q=smart'))->toBe([$this->phone->uuid])
        ->and(hits('?in_stock=1'))->toBe([$this->phone->uuid])
        ->and(hits('?sort=price_asc'))->toBe([$this->shirt->uuid, $this->phone->uuid])
        ->and(hits('?sort=price_desc'))->toBe([$this->phone->uuid, $this->shirt->uuid])
        ->and(hits('?max_price=10000'))->toBe([$this->shirt->uuid])
        ->and(hits('?province=AF-KAB'))->toHaveCount(DB::table('provinces')->where('id', 1)->value('code') === 'AF-KAB' ? 2 : 0)
        ->and(hits('?per_page=1&page=2&sort=price_asc'))->toBe([$this->phone->uuid]);
    $this->getJson('/api/v1/products?category=nope')->assertNotFound();
    $this->getJson("/api/v1/stores/{$this->store->slug}/products")->assertOk()->assertJsonPath('meta.total', 2);
});

it('hides everything of a suspended business, a paused store or an archived product', function () {
    // Store paused (via the vendor API, which emits the outbox event).
    $this->store->forceFill(['status' => 'paused'])->save();
    DB::transaction(fn () => Outbox::record('vendor.store_updated', 'store', $this->store->uuid, ['store_id' => $this->store->id]));
    dispatchOutbox();
    expect(hits())->toBe([]);
    $this->getJson("/api/v1/stores/{$this->store->slug}/products")->assertNotFound();

    $this->store->forceFill(['status' => 'active'])->save();
    DB::transaction(fn () => Outbox::record('vendor.store_updated', 'store', $this->store->uuid, ['store_id' => $this->store->id]));
    dispatchOutbox();
    expect(hits())->toHaveCount(2);

    // Business suspended by an admin through the API.
    $this->postJson("/api/v1/admin/businesses/{$this->b->uuid}/suspend", ['reason' => 'Fraud check'], bearer(adminToken()))->assertOk();
    dispatchOutbox();
    expect(hits())->toBe([]);
    $this->getJson('/api/v1/products/'.DB::table('products')->where('id', $this->phone->product_id)->value('uuid'))->assertNotFound();
});

it('drops stale index entries at read time, even before the projection catches up', function () {
    Business::query()->whereKey($this->b->id)->update(['status' => 'suspended', 'status_reason' => 'x']);
    // No outbox dispatch: the index still has the documents, but listings come from live data.
    expect(app(SearchEngine::class)->documents)->toHaveCount(2)->and(hits())->toBe([]);
});

it('re-indexes when stock runs out or a discount changes the price', function () {
    $url = "/api/v1/vendor/businesses/{$this->b->uuid}/stores/{$this->store->uuid}/offers/{$this->phone->uuid}/stock";
    $this->postJson($url, ['set_on_hand' => 0], bearer($this->token))->assertOk();
    dispatchOutbox();
    expect(app(SearchEngine::class)->documents[$this->phone->uuid]['in_stock'])->toBeFalse();

    $this->postJson("/api/v1/vendor/businesses/{$this->b->uuid}/discounts", [
        'name' => ['en' => 'Half'], 'scope' => 'business', 'type' => 'percent', 'value' => 5000, 'starts_at' => now()->subMinute()->toIso8601String(),
    ], bearer($this->token))->assertCreated();
    dispatchOutbox();
    expect(app(SearchEngine::class)->documents[$this->phone->uuid]['price'])->toBe(15000);
    $this->getJson('/api/v1/products?q=smart')->assertJsonPath('data.0.price.current.amount', 15000)->assertJsonPath('data.0.price.compare_at.amount', 30000);
});

it('works with the PostgreSQL fallback engine', function () {
    app()->instance(SearchEngine::class, new DatabaseEngine);
    expect(hits('?q=smar'))->toBe([$this->phone->uuid])
        ->and(hits('?q=سمارټ'))->toBe([$this->phone->uuid])
        ->and(hits('?category=fashion'))->toBe([$this->shirt->uuid])
        ->and(hits('?sort=price_asc'))->toBe([$this->shirt->uuid, $this->phone->uuid])
        ->and(hits('?q=%27%3B%20drop'))->toBe([]);
});

it('talks to Meilisearch with the expected requests', function () {
    config(['tolbazar.search.meilisearch.host' => 'http://meili.test', 'tolbazar.search.meilisearch.key' => 'search-key']);
    Http::fake([
        'meili.test/indexes/tolbazar_offers/search' => Http::response(['hits' => [['id' => $this->phone->uuid]], 'totalHits' => 1]),
        'meili.test/*' => Http::response(['taskUid' => 1]),
    ]);
    $engine = new MeilisearchEngine('tolbazar_offers');
    app()->instance(SearchEngine::class, $engine);
    app(OfferIndexer::class)->sync([$this->phone->id, $this->shirt->id]);

    expect(hits('?q=phone&category=electronics&min_price=100&in_stock=1&sort=price_asc'))->toBe([$this->phone->uuid]);
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/documents?primaryKey=id') && $r->hasHeader('Authorization', 'Bearer search-key')
        && collect($r->data())->pluck('price', 'id')->all() == [$this->shirt->uuid => 5000, $this->phone->uuid => 30000]);
    $electronics = DB::table('categories')->where('slug', 'electronics')->value('id');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/search')
        && $r['q'] === 'phone' && $r['sort'] === ['price:asc']
        && $r['filter'] === ["category_ids IN [$electronics]", 'price >= 100', 'in_stock = true']);
});

it('indexes into a real Meilisearch when one is configured', function () {
    $host = env('MEILISEARCH_TEST_HOST');
    if (! $host) {
        $this->markTestSkipped('Set MEILISEARCH_TEST_HOST (and MEILISEARCH_TEST_KEY) to run against a real Meilisearch.');
    }
    config(['tolbazar.search.meilisearch.host' => $host, 'tolbazar.search.meilisearch.key' => env('MEILISEARCH_TEST_KEY')]);
    $engine = new MeilisearchEngine('tolbazar_test_offers_'.getmypid());
    app()->instance(SearchEngine::class, $engine);
    try {
        expect(app(OfferIndexer::class)->rebuild())->toBe(2);
        $engine->waitFor((int) $engine->lastTaskUid());
        expect(hits('?q=smart'))->toBe([$this->phone->uuid])
            ->and(hits('?q=smarr'))->toBe([$this->phone->uuid]) // one typo in a 5-letter word
            ->and(hits('?in_stock=1'))->toBe([$this->phone->uuid])
            ->and(hits('?sort=price_asc'))->toBe([$this->shirt->uuid, $this->phone->uuid]);
        // A second rebuild over an existing live index must succeed (index creation is async).
        expect(app(OfferIndexer::class)->rebuild())->toBe(2)
            ->and(hits('?q=smart'))->toBe([$this->phone->uuid]);
    } finally {
        Http::withToken((string) env('MEILISEARCH_TEST_KEY'))->delete(rtrim($host, '/').'/indexes/tolbazar_test_offers_'.getmypid().'_rebuild');
        Http::withToken((string) env('MEILISEARCH_TEST_KEY'))->delete(rtrim($host, '/').'/indexes/tolbazar_test_offers_'.getmypid());
    }
});

it('limits public browsing per client address, at the configured rate', function () {
    config(['tolbazar.search.browse_per_minute' => 2]);
    $from = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip]);

    $from('10.0.0.1')->getJson('/api/v1/products')->assertOk();
    $from('10.0.0.1')->getJson('/api/v1/products/'.DB::table('products')->where('id', $this->phone->product_id)->value('uuid'))->assertOk();
    $from('10.0.0.1')->getJson('/api/v1/products')->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED');
    $from('10.0.0.2')->getJson('/api/v1/products')->assertOk(); // another address has its own allowance
});
