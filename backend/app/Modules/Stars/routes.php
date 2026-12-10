<?php

use App\Modules\Stars\Http\Controllers\AdminStarsController;
use App\Modules\Stars\Http\Controllers\StarsController;
use Illuminate\Support\Facades\Route;

// Public reward catalogue (STARS_ENGINE.md §4).
Route::get('stars/rewards', [StarsController::class, 'rewards'])->middleware('throttle:120,1,stars-public')->name('stars.rewards');

// Customers: balance, history, redemptions, coupons.
Route::middleware(['authenticated', 'abilities:customer:*'])->prefix('me')->name('stars.')->group(function () {
    Route::get('stars', [StarsController::class, 'wallet'])->name('wallet');
    Route::get('stars/transactions', [StarsController::class, 'transactions'])->name('transactions');
    Route::post('stars/redemptions', [StarsController::class, 'redeem'])->middleware(['idempotent', 'throttle:20,1,stars-redeem'])->name('redeem');
    Route::get('coupons', [StarsController::class, 'coupons'])->name('coupons');
});

// Administration (permission stars.manage). Proposals need a second admin to approve.
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:stars.manage'])->prefix('admin/stars')->name('admin.stars.')->group(function () {
    Route::get('rules', [AdminStarsController::class, 'rules'])->name('rules');
    Route::post('rules', [AdminStarsController::class, 'storeRule'])->name('rules.store');
    Route::post('rules/{rule}/approve', [AdminStarsController::class, 'approveRule'])->name('rules.approve');
    Route::post('rules/{rule}/reject', [AdminStarsController::class, 'rejectRule'])->name('rules.reject');
    Route::post('rules/{rule}/retire', [AdminStarsController::class, 'retireRule'])->name('rules.retire');

    Route::get('campaigns', [AdminStarsController::class, 'campaigns'])->name('campaigns');
    Route::post('campaigns', [AdminStarsController::class, 'storeCampaign'])->name('campaigns.store');
    Route::post('campaigns/{campaign}/approve', [AdminStarsController::class, 'approveCampaign'])->name('campaigns.approve');
    Route::post('campaigns/{campaign}/reject', [AdminStarsController::class, 'rejectCampaign'])->name('campaigns.reject');
    Route::post('campaigns/{campaign}/end', [AdminStarsController::class, 'endCampaign'])->name('campaigns.end');

    Route::get('rewards', [AdminStarsController::class, 'rewards'])->name('rewards');
    Route::post('rewards', [AdminStarsController::class, 'storeReward'])->name('rewards.store');
    Route::post('rewards/{reward}/approve', [AdminStarsController::class, 'approveReward'])->name('rewards.approve');
    Route::post('rewards/{reward}/reject', [AdminStarsController::class, 'rejectReward'])->name('rewards.reject');
    Route::post('rewards/{reward}/retire', [AdminStarsController::class, 'retireReward'])->name('rewards.retire');

    Route::get('adjustments', [AdminStarsController::class, 'adjustments'])->name('adjustments');
    Route::post('adjustments', [AdminStarsController::class, 'storeAdjustment'])->name('adjustments.store');
    Route::post('adjustments/{adjustment}/approve', [AdminStarsController::class, 'approveAdjustment'])->name('adjustments.approve');
    Route::post('adjustments/{adjustment}/reject', [AdminStarsController::class, 'rejectAdjustment'])->name('adjustments.reject');

    Route::get('wallets/{customer}', [AdminStarsController::class, 'wallet'])->name('wallets.show');
    Route::post('wallets/{customer}/freeze', [AdminStarsController::class, 'freeze'])->name('wallets.freeze');
    Route::post('wallets/{customer}/unfreeze', [AdminStarsController::class, 'unfreeze'])->name('wallets.unfreeze');
    Route::get('reconciliation', [AdminStarsController::class, 'reconciliation'])->name('reconciliation');
});
