<?php

use App\Modules\Orders\Http\Controllers\AdminOrderController;
use App\Modules\Orders\Http\Controllers\AdminRefundController;
use App\Modules\Orders\Http\Controllers\CheckoutController;
use App\Modules\Orders\Http\Controllers\OrderController;
use App\Modules\Orders\Http\Controllers\VendorOrderController;
use Illuminate\Support\Facades\Route;

// Customer checkout and orders.
Route::middleware(['authenticated', 'abilities:customer:*'])->name('orders.')->group(function () {
    Route::post('checkout/quote', [CheckoutController::class, 'quote'])->middleware('throttle:60,1,checkout-quote')->name('quote');
    Route::post('orders', [OrderController::class, 'store'])->middleware(['throttle:20,1,order-place', 'idempotent'])->name('place');
    Route::get('orders', [OrderController::class, 'index'])->name('index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('show');
    Route::post('orders/{order}/vendor-orders/{vendorOrder}/cancel', [OrderController::class, 'cancel'])->name('cancel');
    Route::post('orders/{order}/vendor-orders/{vendorOrder}/return', [OrderController::class, 'requestReturn'])->name('return');
});

// Vendor: every route resolves the business through the caller's membership (404 otherwise).
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor/businesses/{business}/orders')->name('vendor.orders.')->group(function () {
    Route::get('/', [VendorOrderController::class, 'index'])->name('index');
    Route::get('{vendorOrder}', [VendorOrderController::class, 'show'])->name('show');
    Route::post('{vendorOrder}/accept', [VendorOrderController::class, 'accept'])->name('accept');
    Route::post('{vendorOrder}/reject', [VendorOrderController::class, 'reject'])->name('reject');
    Route::post('{vendorOrder}/preparing', [VendorOrderController::class, 'preparing'])->name('preparing');
    Route::post('{vendorOrder}/ready', [VendorOrderController::class, 'ready'])->name('ready');
    Route::post('{vendorOrder}/ready-for-pickup', [VendorOrderController::class, 'readyForPickup'])->name('ready-for-pickup');
    Route::post('{vendorOrder}/pickup-confirm', [VendorOrderController::class, 'confirmPickup'])->middleware('throttle:30,1,pickup-confirm')->name('pickup-confirm');
    Route::post('{vendorOrder}/cancel', [VendorOrderController::class, 'cancel'])->name('cancel');
    Route::post('{vendorOrder}/accept-return', [VendorOrderController::class, 'acceptReturn'])->name('accept-return');
    Route::post('{vendorOrder}/reject-return', [VendorOrderController::class, 'rejectReturn'])->name('reject-return');
});

// Admin: refund decisions (FINANCE_ENGINE.md §5).
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:refunds.approve'])->prefix('admin/refunds')->name('admin.refunds.')->group(function () {
    Route::get('/', [AdminRefundController::class, 'index'])->name('index');
    Route::post('{refund}/approve', [AdminRefundController::class, 'approve'])->middleware('idempotent')->name('approve');
    Route::post('{refund}/pay', [AdminRefundController::class, 'pay'])->middleware('idempotent')->name('pay');
    Route::post('{refund}/reject', [AdminRefundController::class, 'reject'])->name('reject');
});

// Admin: orders, read only (ADMIN_DASHBOARD.md §3).
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:orders.view'])->prefix('admin/orders')->name('admin.orders.')->group(function () {
    Route::get('/', [AdminOrderController::class, 'index'])->name('index');
    Route::get('{order}', [AdminOrderController::class, 'show'])->name('show');
});
