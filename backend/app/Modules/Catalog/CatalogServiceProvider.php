<?php

namespace App\Modules\Catalog;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Services\CategoryTree;
use App\Modules\Catalog\Services\EloquentProductCatalog;
use App\Modules\Shared\Admin\WorkQueues;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped (per request / job): the category cache never outlives one unit of work.
        $this->app->scoped(CategoryTree::class);
        $this->app->scoped(ProductCatalog::class, EloquentProductCatalog::class);
    }

    public function boot(): void
    {
        // Admin work queues this module owns (ADMIN_DASHBOARD.md §4).
        $this->app->afterResolving(WorkQueues::class, function (WorkQueues $q) {
            $q->register('products', 'products.review', fn () => DB::table('products')->where('status', 'pending_review')->count());
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');
    }
}
