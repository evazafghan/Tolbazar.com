<?php

namespace App\Modules\Geography;

use App\Modules\Geography\Contracts\DeliveryZones;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Geography\Services\EloquentGeoDirectory;
use App\Modules\Geography\Services\PostgisDeliveryZones;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class GeographyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(GeoDirectory::class, EloquentGeoDirectory::class);
        $this->app->scoped(DeliveryZones::class, PostgisDeliveryZones::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
    }
}
