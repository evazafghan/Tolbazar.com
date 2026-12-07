<?php

use App\Modules\Finance\Http\Controllers\AdminFinanceController;
use App\Modules\Finance\Http\Controllers\CommissionRuleController;
use App\Modules\Finance\Http\Controllers\VendorFinanceController;
use Illuminate\Support\Facades\Route;

// Finance staff (FINANCE_ENGINE.md §5–7). Reading needs finance.view; moving cash needs finance.operate.
Route::middleware(['authenticated', 'abilities:admin:*'])->prefix('admin/finance')->name('admin.finance.')->group(function () {
    Route::middleware('permission:finance.view')->group(function () {
        Route::get('journal', [AdminFinanceController::class, 'journal'])->name('journal');
        Route::get('journal/{entry}', [AdminFinanceController::class, 'entry'])->name('entry');
        Route::get('accounts', [AdminFinanceController::class, 'accounts'])->name('accounts');
        Route::get('commission-gaps', [AdminFinanceController::class, 'commissionGaps'])->name('commission-gaps');
        Route::get('cod-remittances', [AdminFinanceController::class, 'remittances'])->name('remittances');
        Route::get('driver-payouts', [AdminFinanceController::class, 'driverPayouts'])->name('driver-payouts');
        Route::get('seller-commission-payments', [AdminFinanceController::class, 'sellerCommissionPayments'])->name('seller-commission-payments');
        Route::get('vendor-payouts', [AdminFinanceController::class, 'vendorPayouts'])->name('vendor-payouts');
        Route::get('reconciliations', [AdminFinanceController::class, 'reconciliations'])->name('reconciliations');
        Route::get('commission-rules', [CommissionRuleController::class, 'index'])->name('rules.index');
    });
    Route::middleware('permission:finance.operate')->group(function () {
        Route::post('journal/{entry}/reverse', [AdminFinanceController::class, 'reverse'])->middleware('idempotent')->name('reverse');
        Route::post('cod-remittances', [AdminFinanceController::class, 'remit'])->middleware('idempotent')->name('remit');
        Route::post('seller-commission-payments', [AdminFinanceController::class, 'recordSellerCommissionPayment'])->middleware('idempotent')->name('seller-commission-payments.store');
        Route::post('driver-payouts', [AdminFinanceController::class, 'createDriverPayout'])->middleware('idempotent')->name('driver-payouts.store');
        Route::post('driver-payouts/{payout}/pay', [AdminFinanceController::class, 'payDriverPayout'])->middleware('idempotent')->name('driver-payouts.pay');
        Route::post('driver-payouts/{payout}/reject', [AdminFinanceController::class, 'rejectDriverPayout'])->name('driver-payouts.reject');
        Route::post('vendor-payouts/{payout}/approve', [AdminFinanceController::class, 'approveVendorPayout'])->middleware('idempotent')->name('vendor-payouts.approve');
        Route::post('vendor-payouts/{payout}/pay', [AdminFinanceController::class, 'payVendorPayout'])->middleware('idempotent')->name('vendor-payouts.pay');
        Route::post('vendor-payouts/{payout}/reject', [AdminFinanceController::class, 'rejectVendorPayout'])->name('vendor-payouts.reject');
        Route::post('reconciliations/{reconciliation}/resolve', [AdminFinanceController::class, 'resolve'])->name('reconciliations.resolve');
    });
    Route::middleware('permission:finance.rules')->group(function () {
        Route::post('commission-rules', [CommissionRuleController::class, 'store'])->name('rules.store');
        Route::post('commission-rules/{rule}/approve', [CommissionRuleController::class, 'approve'])->name('rules.approve');
        Route::post('commission-rules/{rule}/reject', [CommissionRuleController::class, 'reject'])->name('rules.reject');
        Route::post('commission-rules/{rule}/retire', [CommissionRuleController::class, 'retire'])->name('rules.retire');
    });
});

// Vendor: statement and payouts, resolved through the caller's membership (404 otherwise).
Route::middleware(['authenticated', 'abilities:vendor:*'])->prefix('vendor/businesses/{business}/finance')->name('vendor.finance.')->group(function () {
    Route::get('statement', [VendorFinanceController::class, 'statement'])->name('statement');
    Route::get('payouts', [VendorFinanceController::class, 'payouts'])->name('payouts');
    Route::post('payouts', [VendorFinanceController::class, 'requestPayout'])->middleware('idempotent')->name('payouts.store');
});
