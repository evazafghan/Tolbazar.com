<?php

namespace Database\Seeders;

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Models\AuctionImage;
use App\Modules\Auctions\Services\AuctionNumbers;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Discount;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Inventory\Services\OfferEvents;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Shared\Media\ImageProcessor;
use App\Modules\Stars\Services\StarLedger;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Models\Store;
use App\Modules\Vendor\Models\VendorDeliverySetting;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * DEMO DATA — local development and web/mobile fixture recording only.
 *
 * Creates three approved vendors with four stores and ~20 products with generated
 * placeholder photos (flat colour cards, clearly not real product photos), plus one demo
 * auction seller with three auctions (two live, one scheduled), and demo Stars settings (rules,
 * rewards and a customer holding Stars, +93799009002), so the customer apps have real API data
 * to render. The Stars numbers are NOT the owner's reward economics. Refuses to run in production.
 *
 *   php artisan db:seed --class=DemoCatalogSeeder && php artisan outbox:dispatch
 */
class DemoCatalogSeeder extends Seeder
{
    private const MARKER = 'DEMO DATA';

    public function run(ImageProcessor $images, StockService $stock): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoCatalogSeeder must never run in production.');
        }
        if (Business::query()->where('legal_name', 'like', self::MARKER.'%')->exists()) {
            $this->command?->warn('Demo catalogue already present; nothing to do.');

            return;
        }

        foreach ($this->vendors() as $i => $vendor) {
            DB::transaction(function () use ($vendor, $i, $images, $stock) {
                $owner = User::query()->create(['phone' => sprintf('+9379900%04d', $i + 1), 'name' => $vendor['en'].' owner']);
                $owner->assignRole('customer');
                $b = new Business(['legal_name' => self::MARKER.' '.$vendor['en'], 'display_name' => $vendor['name'],
                    'type' => 'sole_trader', 'phone' => sprintf('+9379900%04d', $i + 1), 'province_id' => 1]);
                $b->forceFill(['owner_user_id' => $owner->id, 'status' => 'approved', 'approved_at' => now()])->save();
                BusinessMember::query()->create(['business_id' => $b->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);

                $stores = [];
                foreach ($vendor['stores'] as $s) {
                    $store = new Store($s['attrs'] + ['phone' => $b->phone, 'supports_pickup' => true, 'address_text' => $s['address']]);
                    $store->business_id = $b->id;
                    $store->status = 'active';
                    $store->setPoint(...$s['point']);
                    $store->save();
                    if (isset($s['delivery'])) {
                        // DEMO DATA: the store delivers itself (fees are the demo vendor's own settings).
                        $d = new VendorDeliverySetting;
                        $d->store_id = $store->id;
                        $d->forceFill(['is_enabled' => true, 'max_distance_km' => 15, 'delivery_time_min' => 45, 'delivery_time_max' => 120] + $s['delivery'])->save();
                    }
                    $stores[] = $store;
                }

                foreach ($vendor['products'] as $j => [$category, $name, $price, $qty, $color, $details]) {
                    $p = new Product(['name' => $name, 'condition' => 'new', 'brand' => $vendor['en'],
                        'description' => ['en' => 'Demo product for development.', 'ps' => 'د پراختیا لپاره ازمويښتي توکی.', 'fa' => 'محصول آزمایشی برای توسعه.']]);
                    $p->business_id = $b->id;
                    $p->category_id = DB::table('categories')->where('slug', $category)->value('id');
                    $p->slug = 'demo-'.$b->id.'-'.$j;
                    // Vertical demos are dated a month back so the newest-first lists stay as they were.
                    $p->forceFill(['status' => 'approved', 'approved_at' => $details ? now()->subDays(30) : now()])->save();
                    if ($details) {
                        $vertical = (string) DB::table('categories')->where('id', $p->category_id)->value('vertical');
                        $verticals = app(VerticalDetails::class);
                        $verticals->put('product', $p->id, $vertical, $verticals->validate($vertical, $details, 'product'));
                    }
                    $v = new ProductVariant(['sku' => 'DEMO-'.$b->id.'-'.$j, 'is_default' => true]);
                    $v->product_id = $p->id;
                    $v->save();

                    $stored = $images->store($this->placeholder($color), 'products/'.$p->uuid);
                    ProductImage::query()->create($stored + ['product_id' => $p->id, 'sort' => 0, 'alt' => $name]);

                    foreach ($stores as $k => $store) {
                        $o = new StoreProduct(['price_amount' => $price + $k * 500, 'currency' => 'AFN']);
                        $o->forceFill(['business_id' => $b->id, 'store_id' => $store->id, 'product_id' => $p->id, 'variant_id' => $v->id])->save();
                        Inventory::query()->create(['store_product_id' => $o->id]);
                        if ($qty > 0) {
                            $stock->move($o, 'receive', $qty, null, 'demo seed');
                        }
                        OfferEvents::changed($o);
                    }
                }

                if (isset($vendor['discount'])) {
                    $d = new Discount(['name' => ['en' => 'Demo sale', 'ps' => 'ازمويښتي تخفیف', 'fa' => 'تخفیف آزمایشی'],
                        'scope' => 'business', 'type' => 'percent', 'value' => $vendor['discount'], 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
                    $d->business_id = $b->id;
                    $d->save();
                    OfferEvents::discountsChanged($b->id, $d->uuid);
                }
            });
        }
        $this->auctions($images);
        $this->stars();
        $this->command?->info('Demo catalogue created. Run `php artisan outbox:dispatch` to index it.');
    }

    /** DEMO DATA: a customer selling by auction; the auctions skip moderation (already approved). */
    private function auctions(ImageProcessor $images): void
    {
        DB::transaction(function () use ($images) {
            $seller = User::query()->create(['phone' => '+93799009001', 'name' => 'Demo auction seller']);
            $seller->assignRole('customer');
            DB::table('seller_profiles')->insert(['uuid' => (string) Str::uuid7(), 'user_id' => $seller->id,
                'display_name' => 'DEMO Kabul Collector', 'province_id' => 1, 'bio' => 'DEMO DATA: not a real seller.']);
            $electronics = (int) DB::table('categories')->where('slug', 'electronics')->value('id');
            $items = [
                ['en' => 'Demo: used smartphone, 128 GB', 'ps' => 'ازمويښتي: کارول شوی ګرځنده تلیفون', 'fa' => 'آزمایشی: گوشی کارکرده', 'price' => 800000, 'starts' => -1, 'ends' => 72, 'color' => '#3b6ea5'],
                ['en' => 'Demo: hand-woven Afghan rug', 'ps' => 'ازمويښتي: لاسي اوبدل شوې غالۍ', 'fa' => 'آزمایشی: قالین دست‌باف', 'price' => 1500000, 'starts' => -2, 'ends' => 6, 'color' => '#8c3b3b', 'reserve' => 2500000],
                ['en' => 'Demo: vintage radio', 'ps' => 'ازمويښتي: زوړ راډیو', 'fa' => 'آزمایشی: رادیوی قدیمی', 'price' => 300000, 'starts' => 24, 'ends' => 96, 'color' => '#5b7a3a'],
            ];
            foreach ($items as $it) {
                $a = new Auction;
                $starts = now()->addHours($it['starts']);
                $a->forceFill([
                    'uuid' => (string) Str::uuid7(), 'number' => AuctionNumbers::next(), 'seller_id' => $seller->id,
                    'status' => $it['starts'] < 0 ? 'live' : 'scheduled',
                    'title' => ['en' => $it['en'], 'ps' => $it['ps'], 'fa' => $it['fa']],
                    'description' => ['en' => 'DEMO DATA for development. Not a real item.', 'ps' => 'ازمويښتي معلومات. ریښتینی توکی نه دی.', 'fa' => 'دادهٔ آزمایشی. کالای واقعی نیست.'],
                    'condition' => 'used', 'category_id' => $electronics, 'province_id' => 1,
                    'starting_price_amount' => $it['price'], 'reserve_price_amount' => $it['reserve'] ?? null, 'min_increment_amount' => 10000,
                    'starts_at' => $starts, 'ends_at' => now()->addHours($it['ends']), 'original_ends_at' => now()->addHours($it['ends']),
                    'snipe_window_seconds' => config('tolbazar.auctions.snipe_window_seconds'), 'snipe_extension_seconds' => config('tolbazar.auctions.snipe_extension_seconds'),
                    'max_extensions' => config('tolbazar.auctions.max_extensions'), 'allows_pickup' => true, 'allows_seller_delivery' => true,
                    'submitted_at' => now(), 'moderated_at' => now(),
                ])->save();
                $stored = $images->store($this->placeholder($it['color']), 'auctions/'.$a->uuid);
                (new AuctionImage($stored + ['auction_id' => $a->id, 'sort' => 1]))->save();
            }
        });
    }

    /**
     * DEMO DATA: Stars rules and rewards, proposed and approved by two placeholder users (no admin
     * role, so nobody can sign in as them), and a customer with a DEMO award of 150 Stars.
     */
    private function stars(): void
    {
        DB::transaction(function () {
            [$maker, $checker] = [User::query()->create(['phone' => '+93799009011', 'name' => 'DEMO Stars proposer']),
                User::query()->create(['phone' => '+93799009012', 'name' => 'DEMO Stars approver'])];
            $who = ['requested_by' => $maker->id, 'approved_by' => $checker->id, 'status' => 'active'];
            foreach ([
                ['trigger' => 'purchase_amount', 'config' => json_encode(['per_amount' => 10000, 'stars' => 1, 'min_amount' => 0]), 'expiry_days' => 365],
                ['trigger' => 'first_order', 'stars_fixed' => 50, 'period' => 'once', 'expiry_days' => 365],
                ['trigger' => 'registration', 'stars_fixed' => 20, 'period' => 'once', 'expiry_days' => 365],
            ] as $rule) {
                DB::table('star_rules')->insert($rule + $who + ['uuid' => (string) Str::uuid7(), 'note' => self::MARKER.': not the owner\'s rates', 'approved_at' => now()]);
            }
            foreach ([
                ['name' => ['en' => 'Demo: 100 AFN off', 'ps' => 'ازمويښتي: ۱۰۰ افغانۍ کمښت', 'fa' => 'آزمایشی: ۱۰۰ افغانی تخفیف'], 'cost_stars' => 100, 'value_amount' => 10000, 'min_order_amount' => 50000, 'sort' => 1],
                ['name' => ['en' => 'Demo: 300 AFN off', 'ps' => 'ازمويښتي: ۳۰۰ افغانۍ کمښت', 'fa' => 'آزمایشی: ۳۰۰ افغانی تخفیف'], 'cost_stars' => 250, 'value_amount' => 30000, 'min_order_amount' => 150000, 'sort' => 2],
                ['name' => ['en' => 'Demo: 50 AFN off', 'ps' => 'ازمويښتي: ۵۰ افغانۍ کمښت', 'fa' => 'آزمایشی: ۵۰ افغانی تخفیف'], 'cost_stars' => 60, 'value_amount' => 5000, 'stock' => 0, 'sort' => 3],
            ] as $reward) {
                DB::table('star_reward_items')->insert(['name' => json_encode($reward['name']), 'valid_days' => 30,
                    'description' => json_encode(['en' => self::MARKER, 'ps' => 'ازمويښتي معلومات', 'fa' => 'دادهٔ آزمایشی'])]
                    + $reward + $who + ['uuid' => (string) Str::uuid7()]);
            }
            $customer = User::query()->create(['phone' => '+93799009002', 'name' => 'DEMO Stars customer']);
            $customer->assignRole('customer');
            app(StarLedger::class)->credit($customer->id, 'admin_award', 150, 'demo:award:'.$customer->uuid, 0, null,
                ['note' => self::MARKER, 'created_by' => $checker->id]);
        });
    }

    /** A flat colour card with a lighter disc: obviously a placeholder, not a product photo. */
    private function placeholder(string $hex): UploadedFile
    {
        $img = imagecreatetruecolor(800, 800);
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
        imagefilledellipse($img, 400, 400, 420, 420, imagecolorallocate($img, min(255, $r + 50), min(255, $g + 50), min(255, $b + 50)));
        $path = tempnam(sys_get_temp_dir(), 'demo').'.png';
        imagepng($img, $path);

        return new UploadedFile($path, 'demo.png', 'image/png', null, true);
    }

    /** @return list<array<string, mixed>> products as [category, name, price, qty, colour, vertical details|null] */
    private function vendors(): array
    {
        return array_map(fn (array $v) => ['products' => array_map(fn (array $p) => $p + [5 => null], $v['products'])] + $v, $this->vendorList());
    }

    /** @return list<array<string, mixed>> */
    private function vendorList(): array
    {
        $n = fn (string $ps, string $fa, string $en) => ['ps' => $ps, 'fa' => $fa, 'en' => $en];

        return [
            [
                'en' => 'Kabul Electronics', 'name' => $n('کابل برېښنايي', 'الکترونیک کابل', 'Kabul Electronics'), 'discount' => 1000,
                'stores' => [
                    ['attrs' => ['name' => $n('کابل برېښنايي – ښار نو', 'الکترونیک کابل – شهر نو', 'Kabul Electronics – Shahr-e Naw'), 'slug' => 'kabul-electronics', 'province_id' => 1, 'min_order_amount' => 100000], 'address' => 'Shahr-e Naw', 'point' => [34.533, 69.165], 'delivery' => ['fee_mode' => 'by_distance', 'base_fee_amount' => 5000, 'per_km_amount' => 1000]],
                    ['attrs' => ['name' => $n('کابل برېښنايي – کارته سه', 'الکترونیک کابل – کارته سه', 'Kabul Electronics – Karte Se'), 'slug' => 'kabul-electronics-karte-se', 'province_id' => 1], 'address' => 'Karte Se', 'point' => [34.49, 69.13]],
                ],
                'products' => [
                    ['mobile-phones', $n('ګرځنده تلیفون A15', 'گوشی موبایل A15', 'Smartphone A15'), 1250000, 12, '#2F7FC1'],
                    ['mobile-phones', $n('د تلیفون چارجر', 'شارژر موبایل', 'Phone charger 25W'), 85000, 40, '#6E6E6E'],
                    ['mobile-phones', $n('بې سیمه غوږۍ', 'هدفون بی‌سیم', 'Wireless earbuds'), 220000, 3, '#1D1D1D'],
                    ['electronics', $n('برېښنايي کیتلۍ', 'کتری برقی', 'Electric kettle'), 145000, 15, '#D64545'],
                    ['electronics', $n('LED څراغ', 'چراغ LED', 'LED desk lamp'), 99000, 0, '#E8912D'],
                    ['electronics', $n('سولر پاور بانک', 'پاوربانک خورشیدی', 'Solar power bank'), 310000, 8, '#439D53'],
                ],
            ],
            [
                'en' => 'Herat Bazaar', 'name' => $n('هرات بازار', 'بازار هرات', 'Herat Bazaar'),
                'stores' => [
                    ['attrs' => ['name' => $n('هرات بازار', 'بازار هرات', 'Herat Bazaar'), 'slug' => 'herat-bazaar', 'province_id' => DB::table('provinces')->where('code', 'AF-HER')->value('id') ?? 1], 'address' => 'Chahar Suq', 'point' => [34.343, 62.199]],
                ],
                'products' => [
                    ['handicrafts', $n('لاسي اوبدل شوې غالۍ', 'قالی دستباف', 'Hand-woven rug'), 4500000, 2, '#8C3B2E',
                        ['origin_province' => 'AF-HER', 'materials' => ['wool', 'natural dyes'], 'technique' => 'hand-knotted', 'handmade' => true]],
                    ['handicrafts', $n('د هرات شین شیشه', 'شیشه آبی هرات', 'Herat blue glass vase'), 380000, 6, '#2F7FC1',
                        ['origin_province' => 'AF-HER', 'materials' => ['glass'], 'technique' => 'mouth-blown', 'handmade' => true]],
                    ['fashion', $n('ګنډل شوې خولۍ', 'کلاه دوخت‌دوزی', 'Embroidered cap'), 65000, 25, '#23978E'],
                    ['fashion', $n('افغاني چپن', 'چپن افغانی', 'Afghan chapan coat'), 520000, 4, '#147D76'],
                    ['home-furniture', $n('لرګین ګوډر', 'جعبه چوبی', 'Carved wooden box'), 175000, 9, '#9A6B3F'],
                ],
            ],
            [
                'en' => 'Pamir Grocery', 'name' => $n('پامیر سوپرمارکيټ', 'سوپرمارکت پامیر', 'Pamir Grocery'), 'discount' => 500,
                'stores' => [
                    ['attrs' => ['name' => $n('پامیر سوپرمارکيټ', 'سوپرمارکت پامیر', 'Pamir Grocery'), 'slug' => 'pamir-grocery', 'province_id' => 1, 'min_order_amount' => 50000], 'address' => 'Kart-e Char', 'point' => [34.51, 69.14], 'delivery' => ['fee_mode' => 'flat', 'flat_fee_amount' => 5000, 'free_over_amount' => 300000]],
                ],
                'products' => [
                    ['grocery', $n('شنه چای', 'چای سبز', 'Green tea 500g'), 15000, 120, '#439D53'],
                    ['grocery', $n('کابلي وریجې', 'برنج کابلی', 'Kabuli rice 5kg'), 95000, 60, '#E6E6E6'],
                    ['grocery', $n('وچې مېوې', 'میوه خشک', 'Mixed dried fruit 1kg'), 70000, 35, '#C47A2C'],
                    ['grocery', $n('زعفران', 'زعفران', 'Herat saffron 5g'), 120000, 18, '#D64545'],
                    ['grocery', $n('بادام', 'بادام', 'Almonds 1kg'), 60000, 0, '#B08050'],
                    ['health-beauty', $n('د زیتون صابون', 'صابون زیتون', 'Olive oil soap'), 8000, 200, '#8BAA4F'],
                ],
            ],
            [
                // DEMO DATA: vehicles and property are enquiry-only (no cart); the store's phone is shown instead.
                'en' => 'Kabul Motors', 'name' => $n('کابل موټرز', 'کابل موترز', 'Kabul Motors'),
                'stores' => [
                    ['attrs' => ['name' => $n('کابل موټرز', 'کابل موترز', 'Kabul Motors'), 'slug' => 'kabul-motors', 'province_id' => 1], 'address' => 'Kote Sangi', 'point' => [34.50, 69.12]],
                ],
                'products' => [
                    ['vehicles', $n('ټویوټا کرولا ۲۰۱۵', 'تویوتا کرولا ۲۰۱۵', 'Toyota Corolla 2015'), 85000000, 1, '#6E6E6E',
                        ['make' => 'Toyota', 'model' => 'Corolla', 'year' => 2015, 'mileage_km' => 120000, 'fuel' => 'petrol', 'transmission' => 'automatic',
                            'plate_province' => 'AF-KAB', 'customs_cleared' => true, 'vin' => null]],
                    ['real-estate', $n('په کارته چار کې د کرایې اپارتمان', 'آپارتمان کرایی در کارته چهار', 'Flat for rent in Karte Char'), 5000000, 1, '#9A6B3F',
                        ['purpose' => 'rent', 'property_type' => 'apartment', 'area_m2' => 120, 'rooms' => 3, 'floor' => 2, 'has_deed' => true,
                            'deed_type' => 'sharia', 'features' => ['water', 'electricity', 'solar']]],
                ],
            ],
        ];
    }
}
