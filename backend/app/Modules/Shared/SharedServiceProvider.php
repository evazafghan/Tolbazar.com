<?php

namespace App\Modules\Shared;

use App\Modules\Shared\Admin\WorkQueues;
use App\Modules\Shared\Console\DispatchOutboxCommand;
use App\Modules\Shared\Console\EnsureAuditPartitionsCommand;
use App\Modules\Shared\Console\PruneIdempotencyKeysCommand;
use App\Modules\Shared\Sms\SmsManager;
use App\Modules\Shared\Sms\SmsSender;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, fn ($app) => SmsManager::make($app));
        $this->app->singleton(WorkQueues::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchOutboxCommand::class, EnsureAuditPartitionsCommand::class, PruneIdempotencyKeysCommand::class]);
        }
    }
}
