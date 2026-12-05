<?php

namespace Database\Seeders;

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
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use App\Modules\Vendor\Models\Store;
use App\Modules\Vendor\Models\VendorDeliverySetting;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * DEMO DATA — local development and web/mobile fixture recording only.
 *
 * Creates three approved vendors with four stores and ~20 products with generated
 * placeholder photos (flat colour cards, clearly not real product photos), so the
 * customer apps have real API data to render. Refuses to run in production.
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

                foreach ($vendor['products'] as $j => [$category, $name, $price, $qty, $color]) {
                    $p = new Product(['name' => $name, 'condition' => 'new', 'brand' => $vendor['en'],
                        'description' => ['en' => 'Demo product for development.', 'ps' => 'د پراختیا لپاره ازمويښتي توکی.', 'fa' => 'محصول آزمایشی برای توسعه.']]);
                    $p->business_id = $b->id;
                    $p->category_id = DB::table('categories')->where('slug', $category)->value('id');
                    $p->slug = 'demo-'.$b->id.'-'.$j;
                    $p->forceFill(['status' => 'approved', 'approved_at' => now()])->save();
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
        $this->command?->info('Demo catalogue created. Run `php artisan outbox:dispatch` to index it.');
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

    /** @return list<array<string, mixed>> */
    private function vendors(): array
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
                    ['handicrafts', $n('لاسي اوبدل شوې غالۍ', 'قالی دستباف', 'Hand-woven rug'), 4500000, 2, '#8C3B2E'],
                    ['handicrafts', $n('د هرات شین شیشه', 'شیشه آبی هرات', 'Herat blue glass vase'), 380000, 6, '#2F7FC1'],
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
        ];
    }
}
