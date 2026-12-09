<?php

use App\Modules\Ratings\Http\Controllers\AdminRatingsController;
use App\Modules\Ratings\Http\Controllers\RatingsController;
use App\Modules\Ratings\Http\Controllers\VendorRatingsController;
use Illuminate\Support\Facades\Route;

// Public: a store's ratings (RATING_SYSTEM.md §A8).
Route::get('stores/{slug}/ratings', [RatingsController::class, 'forStore'])->middleware('throttle:120,1,ratings-public')->name('ratings.store');

// Customers rate the stores and drivers that served them.
Route::middleware(['authenticated', 'abilities:customer:*'])->name('ratings.')->group(function () {
    Route::get('me/rating-opportunities', [RatingsController::class, 'opportunities'])->name('opportunities');
    Route::get('me/ratings', [RatingsController::class, 'mine'])->name('mine');
    Route::post('ratings', [RatingsController::class, 'store'])->middleware('throttle:30,1,ratings-write')->name('create');
    Route::patch('ratings/{rating}', [RatingsController::class, 'update'])->middleware('throttle:30,1,ratings-write')->name('update');
    Route::post('ratings/{rating}/report', [RatingsController::class, 'report'])->middleware('throttle:20,1,ratings-report')->name('report');
});

// TolBazar drivers see their own summary.
Route::middleware(['authenticated', 'abilities:driver:*'])->get('driver/ratings', [RatingsController::class, 'driverSummary'])->name('driver.ratings');

// Vendors: their stores' ratings and one public reply each.
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor/businesses/{business}/ratings')->name('vendor.ratings.')->group(function () {
    Route::get('/', [VendorRatingsController::class, 'index'])->name('index');
    Route::post('{rating}/response', [VendorRatingsController::class, 'respond'])->name('respond');
});

// Moderation.
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:ratings.moderate'])->prefix('admin/ratings')->name('admin.ratings.')->group(function () {
    Route::get('/', [AdminRatingsController::class, 'index'])->name('index');
    Route::post('{rating}/{action}', [AdminRatingsController::class, 'moderate'])->whereIn('action', ['publish', 'hide', 'remove', 'restore', 'hide_response'])->name('moderate');
    Route::post('{rating}/reports/{outcome}', [AdminRatingsController::class, 'reports'])->whereIn('outcome', ['resolve', 'dismiss'])->name('reports');
});
