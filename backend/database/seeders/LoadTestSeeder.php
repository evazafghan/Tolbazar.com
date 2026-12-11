<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserAddress;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Search\Contracts\OfferListings;
use App\Modules\Vendor\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * LOAD TEST DATA — throwaway *_e2e / *_load databases only (loadtest/run.sh).
 *
 * On top of the demo catalogue (DemoCatalogSeeder): LOADTEST_USERS customers (default 300) with a
 * verified phone, a Kabul address and a customer-app token each, and enough stock on every demo
 * offer for the run. Writes the tokens and ids the k6 scripts need to LOADTEST_OUT (JSON, default
 * storage/app/loadtest.json, never committed). Refuses production and any database whose name does
 * not end in _e2e or _load, because the file it writes holds live bearer tokens.
 */
class LoadTestSeeder extends Seeder
{
    public function run(TokenIssuer $tokens, StockService $stock, OfferListings $listings): void
    {
        $db = (string) config('database.connections.'.config('database.default').'.database');
        if (app()->environment('production') || ! preg_match('/_(e2e|load)$/', $db)) {
            throw new RuntimeException("LoadTestSeeder runs only outside production on a *_e2e or *_load database (got $db).");
        }
        $this->call(DemoCatalogSeeder::class);

        $count = max(1, (int) config('tolbazar.test_data.loadtest_users'));
        $users = [];
        for ($i = 1; $i <= $count; $i++) {
            $users[] = DB::transaction(function () use ($i, $tokens) {
                $u = User::query()->create(['phone' => sprintf('+9379850%04d', $i), 'name' => "Load test customer $i", 'locale' => 'ps-AF']);
                $u->forceFill(['phone_verified_at' => now(), 'status' => 'active'])->save();
                $u->assignRole('customer');
                $a = new UserAddress(['recipient_name' => "Load test $i", 'recipient_phone' => $u->phone, 'province_id' => 1,
                    'landmark' => 'LOAD TEST', 'address_line' => 'LOAD TEST address', 'label' => 'Home']);
                $a->user_id = $u->id;
                $a->setPoint(34.53 + ($i % 20) / 1000, 69.17 + ($i % 17) / 1000);
                $a->save();
                $token = $tokens->issue($u, 'customer', ['name' => 'k6', 'platform' => 'android'], Request::create('/'), 'otp')['token'];

                return ['token' => $token, 'address' => $a->refresh()->uuid];
            });
        }

        // Stock for every purchasable demo offer, so the checkout test measures ordering, not "sold out".
        $offers = [];
        $pickupStores = Store::query()->where('status', 'active')->where('supports_pickup', true)->pluck('uuid', 'id');
        StoreProduct::query()->whereIn('store_id', $pickupStores->keys())->each(function (StoreProduct $o) use ($stock, $pickupStores, &$offers) {
            DB::transaction(fn () => $stock->move($o, 'receive', 1_000_000, null, 'LOAD TEST stock'));
            $offers[] = ['offer' => $o->uuid, 'store' => $pickupStores[$o->store_id]];
        });
        // Only what a customer can put in a cart: visible, and not an enquiry-only listing (homes, vehicles).
        $buyable = $listings->byUuids(array_column($offers, 'offer'));
        $offers = array_values(array_filter($offers, fn ($o) => isset($buyable[$o['offer']]) && $buyable[$o['offer']]->visible && ! $buyable[$o['offer']]->enquiryOnly));

        $auctions = DB::table('auctions')->where('status', 'live')->where('ends_at', '>', now()->addHour())->pluck('uuid')->all();
        if ($offers === [] || $auctions === []) {
            throw new RuntimeException('The demo catalogue has no pickup offers or no live auctions to load-test.');
        }

        $out = (string) (config('tolbazar.test_data.loadtest_out') ?? storage_path('app/loadtest.json'));
        file_put_contents($out, json_encode(['users' => $users, 'offers' => $offers, 'auctions' => $auctions], JSON_PRETTY_PRINT));
        @chmod($out, 0600);
        $this->command?->info(sprintf('Load test data: %d customers, %d offers, %d live auctions → %s', $count, count($offers), count($auctions), $out));
    }
}
