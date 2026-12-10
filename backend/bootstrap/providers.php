<?php

use App\Modules\Admin\AdminServiceProvider;
use App\Modules\Auctions\AuctionsServiceProvider;
use App\Modules\Cart\CartServiceProvider;
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Delivery\DeliveryServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Geography\GeographyServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Inventory\InventoryServiceProvider;
use App\Modules\Orders\OrdersServiceProvider;
use App\Modules\Ratings\RatingsServiceProvider;
use App\Modules\Search\SearchServiceProvider;
use App\Modules\Shared\SharedServiceProvider;
use App\Modules\Stars\StarsServiceProvider;
use App\Modules\Vendor\VendorServiceProvider;
use App\Modules\Verticals\VerticalsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    // Modules (order: kernel first, then by dependency — see MODULE_DEPENDENCIES.md)
    SharedServiceProvider::class,
    GeographyServiceProvider::class,
    IdentityServiceProvider::class,
    VendorServiceProvider::class,
    CatalogServiceProvider::class,
    InventoryServiceProvider::class,
    SearchServiceProvider::class,
    CartServiceProvider::class,
    OrdersServiceProvider::class,
    DeliveryServiceProvider::class,
    FinanceServiceProvider::class,
    AuctionsServiceProvider::class,
    StarsServiceProvider::class,
    RatingsServiceProvider::class,
    VerticalsServiceProvider::class,
    AdminServiceProvider::class,
];
