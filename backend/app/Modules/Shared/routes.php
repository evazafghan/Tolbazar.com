<?php

use App\Modules\Shared\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Readiness (database + Redis), unauthenticated: uptime monitor, container health checks, deploy smoke test.
Route::get('health', HealthController::class)->name('health');
