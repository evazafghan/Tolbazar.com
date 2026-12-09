<?php

use App\Modules\Admin\Http\Controllers\AuditLogController;
use App\Modules\Admin\Http\Controllers\DashboardController;
use App\Modules\Admin\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// ADMIN_DASHBOARD.md §3.
Route::middleware(['authenticated', 'abilities:admin:*'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('reports/sales', [ReportController::class, 'sales'])->middleware(['permission:reports.view', 'throttle:60,1,admin-reports'])->name('reports.sales');
    Route::get('reports/finance', [ReportController::class, 'finance'])->middleware(['permission:finance.view', 'throttle:60,1,admin-reports'])->name('reports.finance');
    Route::get('audit-logs', AuditLogController::class)->middleware('permission:audit.view')->name('audit-logs');
});
