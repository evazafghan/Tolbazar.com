<?php

use App\Modules\Catalog\Http\Controllers\Admin\CategoryAdminController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductReviewController;
use App\Modules\Catalog\Http\Controllers\CategoryController;
use App\Modules\Catalog\Http\Controllers\ProductController;
use App\Modules\Catalog\Http\Controllers\ProductImageController;
use App\Modules\Catalog\Http\Controllers\VariantController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');

// Vendor: every route resolves the business through the caller's membership (404 otherwise).
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor/businesses/{business}/products')->name('vendor.products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::post('/', [ProductController::class, 'store'])->middleware('throttle:120,60,product-create')->name('store');
    Route::prefix('{product}')->group(function () {
        Route::get('/', [ProductController::class, 'show'])->name('show');
        Route::patch('/', [ProductController::class, 'update'])->name('update');
        Route::delete('/', [ProductController::class, 'destroy'])->name('destroy');
        Route::post('submit', [ProductController::class, 'submit'])->name('submit');
        Route::post('archive', [ProductController::class, 'archive'])->name('archive');
        Route::post('restore', [ProductController::class, 'restore'])->name('restore');
        Route::post('variants', [VariantController::class, 'store'])->name('variants.store');
        Route::patch('variants/{variant}', [VariantController::class, 'update'])->name('variants.update');
        Route::delete('variants/{variant}', [VariantController::class, 'destroy'])->name('variants.destroy');
        Route::post('images', [ProductImageController::class, 'store'])->middleware('throttle:200,60,product-image')->name('images.store');
        Route::patch('images/{image}', [ProductImageController::class, 'update'])->name('images.update');
        Route::delete('images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');
    });
});

// Admin
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:categories.manage'])->prefix('admin/categories')->name('admin.categories.')->group(function () {
    Route::get('/', [CategoryAdminController::class, 'index'])->name('index');
    Route::post('/', [CategoryAdminController::class, 'store'])->name('store');
    Route::get('{category}', [CategoryAdminController::class, 'show'])->name('show');
    Route::patch('{category}', [CategoryAdminController::class, 'update'])->name('update');
    Route::post('{category}/attributes', [CategoryAdminController::class, 'storeAttribute'])->name('attributes.store');
    Route::patch('{category}/attributes/{attribute}', [CategoryAdminController::class, 'updateAttribute'])->name('attributes.update');
    Route::delete('{category}/attributes/{attribute}', [CategoryAdminController::class, 'destroyAttribute'])->name('attributes.destroy');
});
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:products.review'])->prefix('admin/products')->name('admin.products.')->group(function () {
    Route::get('/', [ProductReviewController::class, 'index'])->name('index');
    Route::get('{product}', [ProductReviewController::class, 'show'])->name('show');
    Route::post('{product}/approve', [ProductReviewController::class, 'approve'])->name('approve');
    Route::post('{product}/reject', [ProductReviewController::class, 'reject'])->name('reject');
});
