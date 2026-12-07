<?php

use App\Modules\Geography\Http\Controllers\AdminZoneController;
use App\Modules\Geography\Http\Controllers\ProvinceController;
use Illuminate\Support\Facades\Route;

Route::get('geo/provinces', [ProvinceController::class, 'index'])->name('geo.provinces.index');

// Admin: delivery zones (DELIVERY_ENGINE.md §2).
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:delivery.rules'])->prefix('admin/delivery-zones')->name('admin.zones.')->group(function () {
    Route::get('/', [AdminZoneController::class, 'index'])->name('index');
    Route::post('/', [AdminZoneController::class, 'store'])->name('store');
    Route::patch('{zone}', [AdminZoneController::class, 'update'])->name('update');
});
