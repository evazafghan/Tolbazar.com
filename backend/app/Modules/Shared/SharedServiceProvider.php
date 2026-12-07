<?php

namespace App\Modules\Shared;

use App\Modules\Shared\Console\DispatchOutboxCommand;
use App\Modules\Shared\Console\EnsureAuditPartitionsCommand;
use App\Modules\Shared\Console\PruneIdempotencyKeysCommand;
use App\Modules\Shared\Sms\SmsManager;
use App\Modules\Shared\Sms\SmsSender;
use Illuminate\Support\ServiceProvider;

final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, fn ($app) => SmsManager::make($app));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchOutboxCommand::class, EnsureAuditPartitionsCommand::class, PruneIdempotencyKeysCommand::class]);
        }
    }
}
