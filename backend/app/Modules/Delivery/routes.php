<?php

use App\Modules\Delivery\Http\Controllers\AdminDeliveryController;
use App\Modules\Delivery\Http\Controllers\AdminDriverController;
use App\Modules\Delivery\Http\Controllers\DriverAppController;
use App\Modules\Delivery\Http\Controllers\DriverApplicationController;
use App\Modules\Delivery\Http\Controllers\TrackingController;
use App\Modules\Delivery\Http\Controllers\VendorDeliveryController;
use Illuminate\Support\Facades\Route;

// Customer app: apply to drive, and track a delivery.
Route::middleware(['authenticated', 'abilities:customer:*'])->group(function () {
    Route::get('driver-application', [DriverApplicationController::class, 'show'])->name('driver-application.show');
    Route::post('driver-application', [DriverApplicationController::class, 'store'])->middleware('throttle:10,60,driver-apply')->name('driver-application.store');
    Route::post('driver-application/documents', [DriverApplicationController::class, 'uploadDocument'])->middleware('throttle:30,60,driver-document')->name('driver-application.documents');
    Route::get('orders/{order}/vendor-orders/{vendorOrder}/delivery', [TrackingController::class, 'show'])->name('orders.delivery');
});

// Driver app (platform drivers and vendor drivers).
Route::middleware(['authenticated', 'abilities:driver:*'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('me', [DriverAppController::class, 'me'])->name('me');
    Route::post('availability', [DriverAppController::class, 'availability'])->name('availability');
    Route::post('locations', [DriverAppController::class, 'locations'])->middleware('throttle:30,1,driver-locations')->name('locations');
    Route::get('offers', [DriverAppController::class, 'offers'])->name('offers');
    Route::post('offers/{offer}/accept', [DriverAppController::class, 'accept'])->name('offers.accept');
    Route::post('offers/{offer}/reject', [DriverAppController::class, 'reject'])->name('offers.reject');
    Route::get('jobs', [DriverAppController::class, 'jobs'])->name('jobs');
    Route::get('jobs/{job}', [DriverAppController::class, 'show'])->name('jobs.show');
    Route::post('jobs/{job}/arrived-pickup', [DriverAppController::class, 'arrivedPickup'])->name('jobs.arrived-pickup');
    Route::post('jobs/{job}/picked-up', [DriverAppController::class, 'pickedUp'])->name('jobs.picked-up');
    Route::post('jobs/{job}/arrived-dropoff', [DriverAppController::class, 'arrivedDropoff'])->name('jobs.arrived-dropoff');
    Route::post('jobs/{job}/deliver', [DriverAppController::class, 'deliver'])->middleware('throttle:20,1,delivery-code')->name('jobs.deliver');
    Route::post('jobs/{job}/fail', [DriverAppController::class, 'fail'])->name('jobs.fail');
    Route::post('jobs/{job}/release', [DriverAppController::class, 'release'])->name('jobs.release');
    Route::get('earnings', [DriverAppController::class, 'earnings'])->name('earnings');
});

// Vendor: own drivers and delivery jobs; every route resolves the business through membership (404 otherwise).
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor/businesses/{business}')->name('vendor.delivery.')->group(function () {
    Route::get('drivers', [VendorDeliveryController::class, 'drivers'])->name('drivers.index');
    Route::post('drivers', [VendorDeliveryController::class, 'addDriver'])->name('drivers.store');
    Route::patch('drivers/{driver}', [VendorDeliveryController::class, 'updateDriver'])->name('drivers.update');
    Route::get('delivery-jobs', [VendorDeliveryController::class, 'jobs'])->name('jobs');
    Route::get('orders/{vendorOrder}/delivery', [VendorDeliveryController::class, 'orderDelivery'])->name('order');
    Route::post('orders/{vendorOrder}/delivery/assign', [VendorDeliveryController::class, 'assign'])->name('assign');
    Route::post('orders/{vendorOrder}/delivery/redispatch', [VendorDeliveryController::class, 'redispatch'])->name('redispatch');
});

// Admin
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:drivers.review'])->prefix('admin/drivers')->name('admin.drivers.')->group(function () {
    Route::get('/', [AdminDriverController::class, 'index'])->name('index');
    Route::get('{driver}', [AdminDriverController::class, 'show'])->name('show');
    Route::post('{driver}/approve', [AdminDriverController::class, 'approve'])->name('approve');
    Route::post('{driver}/reject', [AdminDriverController::class, 'reject'])->name('reject');
    Route::post('{driver}/suspend', [AdminDriverController::class, 'suspend'])->name('suspend');
    Route::post('{driver}/reinstate', [AdminDriverController::class, 'reinstate'])->name('reinstate');
    Route::post('{driver}/documents/{document}/review', [AdminDriverController::class, 'reviewDocument'])->name('documents.review');
    Route::get('{driver}/documents/{document}/file', [AdminDriverController::class, 'downloadDocument'])->name('documents.download');
});
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:delivery.rules'])->prefix('admin/delivery-fee-rules')->name('admin.fee-rules.')->group(function () {
    Route::get('/', [AdminDeliveryController::class, 'rules'])->name('index');
    Route::post('/', [AdminDeliveryController::class, 'storeRule'])->name('store');
    Route::post('{rule}/deactivate', [AdminDeliveryController::class, 'deactivateRule'])->name('deactivate');
});
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:delivery.dispatch'])->prefix('admin/delivery-jobs')->name('admin.delivery-jobs.')->group(function () {
    Route::get('/', [AdminDeliveryController::class, 'queue'])->name('queue');
    Route::post('{job}/assign', [AdminDeliveryController::class, 'assign'])->name('assign');
});
