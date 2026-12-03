<?php

use App\Modules\Geography\GeographyServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Shared\SharedServiceProvider;
use App\Modules\Vendor\VendorServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    // Modules (order: kernel first, then by dependency — see MODULE_DEPENDENCIES.md)
    SharedServiceProvider::class,
    GeographyServiceProvider::class,
    IdentityServiceProvider::class,
    VendorServiceProvider::class,
];
