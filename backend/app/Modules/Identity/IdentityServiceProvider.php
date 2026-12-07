<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Console\CreateAdminCommand;
use App\Modules\Identity\Contracts\AccountSignals;
use App\Modules\Identity\Contracts\AddressBook;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Services\DbAccountSignals;
use App\Modules\Identity\Services\EloquentAddressBook;
use App\Modules\Identity\Services\EloquentUserDirectory;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(UserDirectory::class, EloquentUserDirectory::class);
        $this->app->scoped(AccountSignals::class, DbAccountSignals::class);
        $this->app->scoped(AddressBook::class, EloquentAddressBook::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([CreateAdminCommand::class]);
        }
    }
}
