<?php

use App\Modules\Vendor\Http\Controllers\Admin\BusinessReviewController;
use App\Modules\Vendor\Http\Controllers\BusinessController;
use App\Modules\Vendor\Http\Controllers\DocumentController;
use App\Modules\Vendor\Http\Controllers\InvitationController;
use App\Modules\Vendor\Http\Controllers\MemberController;
use App\Modules\Vendor\Http\Controllers\StoreController;
use App\Modules\Vendor\Http\Controllers\StorefrontController;
use App\Modules\Vendor\Http\Controllers\StoreSettingsController;
use App\Modules\Vendor\Http\Controllers\StoreStaffController;
use Illuminate\Support\Facades\Route;

// Public storefront
Route::get('stores/{slug}', [StorefrontController::class, 'show'])->name('stores.show');

// Vendor apps. Every route below resolves the business through the caller's membership (404 otherwise).
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
    Route::post('invitations/{invitation}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
    Route::post('invitations/{invitation}/decline', [InvitationController::class, 'decline'])->name('invitations.decline');

    Route::get('businesses', [BusinessController::class, 'index'])->name('businesses.index');
    Route::post('businesses', [BusinessController::class, 'store'])->middleware('throttle:10,60,business-create')->name('businesses.store');
    Route::prefix('businesses/{business}')->group(function () {
        Route::get('/', [BusinessController::class, 'show'])->name('businesses.show');
        Route::patch('/', [BusinessController::class, 'update'])->name('businesses.update');
        Route::post('submit', [BusinessController::class, 'submit'])->name('businesses.submit');

        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('documents', [DocumentController::class, 'store'])->middleware('throttle:30,60,business-document')->name('documents.store');
        Route::get('documents/{document}/file', [DocumentController::class, 'download'])->name('documents.download');

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::post('members', [MemberController::class, 'store'])->middleware('throttle:30,60,member-invite')->name('members.store');
        Route::patch('members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

        Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
        Route::post('stores', [StoreController::class, 'store'])->name('stores.store');
        Route::prefix('stores/{store}')->group(function () {
            Route::get('/', [StoreController::class, 'show'])->name('stores.show');
            Route::patch('/', [StoreController::class, 'update'])->name('stores.update');
            Route::get('hours', [StoreSettingsController::class, 'hours'])->name('stores.hours.show');
            Route::put('hours', [StoreSettingsController::class, 'updateHours'])->name('stores.hours.update');
            Route::get('delivery-settings', [StoreSettingsController::class, 'deliverySettings'])->name('stores.delivery.show');
            Route::put('delivery-settings', [StoreSettingsController::class, 'updateDeliverySettings'])->name('stores.delivery.update');
            Route::get('staff', [StoreStaffController::class, 'index'])->name('stores.staff.index');
            Route::put('staff/{member}', [StoreStaffController::class, 'upsert'])->name('stores.staff.upsert');
            Route::delete('staff/{member}', [StoreStaffController::class, 'destroy'])->name('stores.staff.destroy');
        });
    });
});

// Admin review
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:businesses.review'])->prefix('admin/businesses')->name('admin.businesses.')->group(function () {
    Route::get('/', [BusinessReviewController::class, 'index'])->name('index');
    Route::get('{business}', [BusinessReviewController::class, 'show'])->name('show');
    Route::post('{business}/approve', [BusinessReviewController::class, 'approve'])->name('approve');
    Route::post('{business}/reject', [BusinessReviewController::class, 'reject'])->name('reject');
    Route::post('{business}/suspend', [BusinessReviewController::class, 'suspend'])->name('suspend');
    Route::post('{business}/reinstate', [BusinessReviewController::class, 'reinstate'])->name('reinstate');
    Route::post('{business}/documents/{document}/review', [BusinessReviewController::class, 'reviewDocument'])->name('documents.review');
    Route::get('{business}/documents/{document}/file', [BusinessReviewController::class, 'downloadDocument'])->name('documents.download');
});
