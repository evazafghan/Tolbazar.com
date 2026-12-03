<?php

use App\Modules\Inventory\Http\Controllers\DiscountController;
use App\Modules\Inventory\Http\Controllers\OfferController;
use Illuminate\Support\Facades\Route;

// Vendor: every route resolves the business through the caller's membership (404 otherwise).
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor/businesses/{business}')->name('vendor.')->group(function () {
    Route::prefix('stores/{store}/offers')->name('offers.')->group(function () {
        Route::get('/', [OfferController::class, 'index'])->name('index');
        Route::post('/', [OfferController::class, 'store'])->name('store');
        Route::get('{offer}', [OfferController::class, 'show'])->name('show');
        Route::patch('{offer}', [OfferController::class, 'update'])->name('update');
        Route::post('{offer}/stock', [OfferController::class, 'stock'])->middleware('throttle:600,60,stock-move')->name('stock');
        Route::get('{offer}/movements', [OfferController::class, 'movements'])->name('movements');
    });

    Route::get('discounts', [DiscountController::class, 'index'])->name('discounts.index');
    Route::post('discounts', [DiscountController::class, 'store'])->name('discounts.store');
    Route::patch('discounts/{discount}', [DiscountController::class, 'update'])->name('discounts.update');
    Route::delete('discounts/{discount}', [DiscountController::class, 'destroy'])->name('discounts.destroy');
});
