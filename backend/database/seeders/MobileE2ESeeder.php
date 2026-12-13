<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserAddress;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * TEST DATA — the Flutter integration tests against a live API (mobile/integration_test.sh), *_e2e databases only.
 *
 * On top of the demo catalogue: a Kabul delivery zone with a platform fee rule, platform delivery switched on for
 * the demo store "Kabul Electronics – Shahr-e Naw", a customer with a saved address, an approved platform driver,
 * and app tokens for the customer, the driver and the store's owner. Writes them to E2E_OUT (JSON, never committed;
 * deleted by the script that started it). Refuses production and any database not named *_e2e.
 */
class MobileE2ESeeder extends Seeder
{
    public function run(TokenIssuer $tokens): void
    {
        $db = (string) config('database.connections.'.config('database.default').'.database');
        if (app()->environment('production') || ! str_ends_with($db, '_e2e')) {
            throw new RuntimeException("MobileE2ESeeder runs only outside production on a *_e2e database (got $db).");
        }
        $this->call(DemoCatalogSeeder::class);
        $device = fn (string $platform = 'android') => ['name' => 'integration test', 'platform' => $platform];

        $data = DB::transaction(function () use ($tokens, $device) {
            // TEST DATA: a zone around central Kabul and a platform fee rule (not the owner's fees).
            $poly = json_encode(['type' => 'Polygon', 'coordinates' => [[[69.05, 34.45], [69.30, 34.45], [69.30, 34.62], [69.05, 34.62], [69.05, 34.45]]]]);
            $zone = DB::selectOne("INSERT INTO delivery_zones (uuid, province_id, name, area)
                VALUES (?, 1, '{\"ps\":\"کابل (ازموینه)\",\"fa\":\"کابل (آزمایشی)\",\"en\":\"Kabul (TEST)\"}', ST_Multi(ST_GeomFromGeoJSON(?))::geography) RETURNING id",
                [(string) Str::uuid7(), $poly])->id;
            DB::table('delivery_fee_rules')->insert(['uuid' => (string) Str::uuid7(), 'zone_id' => $zone, 'base_amount' => 5000,
                'per_km_amount' => 2000, 'min_amount' => 6000, 'max_amount' => 40000, 'surge_bps' => 0, 'platform_commission_bps' => 2000]);

            $store = Store::query()->where('slug', 'kabul-electronics')->firstOrFail();
            $store->forceFill(['supports_platform_delivery' => true])->save();
            $business = Business::query()->findOrFail($store->business_id);
            $owner = User::query()->findOrFail($business->owner_user_id);
            $offer = DB::table('store_products')->where('store_id', $store->id)->orderBy('id')->value('uuid');

            $customer = $this->user('+93798000001', 'Integration test customer');
            $customer->assignRole('customer');
            $address = new UserAddress(['recipient_name' => 'Integration test', 'recipient_phone' => $customer->phone, 'province_id' => 1,
                'landmark' => 'TEST address', 'address_line' => 'TEST street', 'label' => 'Home']);
            $address->user_id = $customer->id;
            $address->setPoint(34.54, 69.18);
            $address->save();

            $driverUser = $this->user('+93798000002', 'Integration test driver');
            DB::table('drivers')->insert(['uuid' => (string) Str::uuid7(), 'user_id' => $driverUser->id, 'status' => 'approved',
                'province_id' => 1, 'vehicle_type' => 'motorcycle']);

            return [
                'customer' => ['token' => $tokens->issue($customer, 'customer', $device(), Request::create('/'), 'otp')['token'],
                    'address' => $address->refresh()->uuid, 'phone' => $customer->phone],
                'driver' => ['token' => $tokens->issue($driverUser, 'driver', $device(), Request::create('/'), 'otp')['token'], 'phone' => $driverUser->phone],
                'vendor' => ['token' => $tokens->issue($owner, 'vendor', $device(), Request::create('/'), 'password')['token'], 'business' => $business->uuid],
                'store' => $store->uuid,
                'offer' => $offer,
            ];
        });

        $out = (string) (config('tolbazar.test_data.mobile_e2e_out') ?? storage_path('app/mobile-e2e.json'));
        file_put_contents($out, json_encode($data, JSON_PRETTY_PRINT));
        @chmod($out, 0600);
        $this->command?->info("Mobile integration test data → $out");
    }

    private function user(string $phone, string $name): User
    {
        $u = User::query()->create(['phone' => $phone, 'name' => $name, 'locale' => 'ps-AF']);
        $u->forceFill(['phone_verified_at' => now(), 'status' => 'active'])->save();

        return $u;
    }
}
