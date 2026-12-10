<?php

use App\Modules\Auctions\Http\Controllers\AdminAuctionController;
use App\Modules\Auctions\Http\Controllers\AuctionController;
use App\Modules\Auctions\Http\Controllers\AuctionTransactionController;
use App\Modules\Auctions\Http\Controllers\MyAuctionController;
use Illuminate\Support\Facades\Route;

// Public browsing (AUCTION_ENGINE.md §3). A customer token is optional and only adds `viewer`.
Route::middleware('throttle:240,1,auctions-public')->name('auctions.')->group(function () {
    Route::get('auctions', [AuctionController::class, 'index'])->name('index');
    Route::get('auctions/{auction}', [AuctionController::class, 'show'])->name('show');
    Route::get('auctions/{auction}/bids', [AuctionController::class, 'bidHistory'])->name('bids');
    Route::get('sellers/{seller}', [AuctionController::class, 'seller'])->name('seller');
});

// Customers: selling, bidding, watchlist, won/sold auctions.
Route::middleware(['authenticated', 'abilities:customer:*'])->name('auctions.')->group(function () {
    Route::post('auctions/{auction}/bids', [AuctionController::class, 'bid'])->middleware(['idempotent', 'throttle:60,1,auction-bid'])->name('bid');

    Route::get('me/seller-profile', [MyAuctionController::class, 'profile'])->name('profile');
    Route::put('me/seller-profile', [MyAuctionController::class, 'saveProfile'])->name('profile.save');
    Route::prefix('me/auctions')->name('mine.')->group(function () {
        Route::get('/', [MyAuctionController::class, 'index'])->name('index');
        Route::post('/', [MyAuctionController::class, 'store'])->middleware('throttle:30,60,auction-create')->name('store');
        Route::get('{auction}', [MyAuctionController::class, 'show'])->name('show');
        Route::patch('{auction}', [MyAuctionController::class, 'update'])->name('update');
        Route::post('{auction}/submit', [MyAuctionController::class, 'submit'])->name('submit');
        Route::post('{auction}/cancel', [MyAuctionController::class, 'cancel'])->name('cancel');
        Route::post('{auction}/images', [MyAuctionController::class, 'addImage'])->middleware('throttle:120,60,auction-image')->name('images.store');
        Route::delete('{auction}/images/{image}', [MyAuctionController::class, 'removeImage'])->name('images.destroy');
    });

    Route::get('me/watchlist/auctions', [AuctionController::class, 'watchlist'])->name('watchlist');
    Route::put('me/watchlist/auctions/{auction}', [AuctionController::class, 'watch'])->name('watch');
    Route::delete('me/watchlist/auctions/{auction}', [AuctionController::class, 'unwatch'])->name('unwatch');
    Route::get('me/auction-bids', [AuctionController::class, 'myBids'])->name('my-bids');

    Route::prefix('me/auction-transactions')->name('transactions.')->group(function () {
        Route::get('/', [AuctionTransactionController::class, 'index'])->name('index');
        Route::get('{transaction}', [AuctionTransactionController::class, 'show'])->name('show');
        Route::post('{transaction}/handed-over', [AuctionTransactionController::class, 'handedOver'])->name('handed-over');
        Route::post('{transaction}/confirm-received', [AuctionTransactionController::class, 'confirmReceived'])->name('confirm-received');
        Route::post('{transaction}/no-show', [AuctionTransactionController::class, 'noShow'])->name('no-show');
        Route::post('{transaction}/dispute', [AuctionTransactionController::class, 'dispute'])->name('dispute');
    });
});

// Moderation (permission auctions.moderate).
Route::middleware(['authenticated', 'abilities:admin:*', 'permission:auctions.moderate'])->prefix('admin')->name('admin.auctions.')->group(function () {
    Route::get('auctions', [AdminAuctionController::class, 'index'])->name('index');
    Route::get('auctions/{auction}', [AdminAuctionController::class, 'show'])->name('show');
    Route::post('auctions/{auction}/approve', [AdminAuctionController::class, 'approve'])->name('approve');
    Route::post('auctions/{auction}/reject', [AdminAuctionController::class, 'reject'])->name('reject');
    Route::post('auctions/{auction}/cancel', [AdminAuctionController::class, 'cancel'])->name('cancel');
    Route::post('auction-sellers/{seller}/suspend', [AdminAuctionController::class, 'suspendSeller'])->name('sellers.suspend');
    Route::post('auction-sellers/{seller}/reinstate', [AdminAuctionController::class, 'reinstateSeller'])->name('sellers.reinstate');
    Route::get('auction-disputes', [AdminAuctionController::class, 'disputes'])->name('disputes');
    Route::post('auction-disputes/{transaction}/resolve', [AdminAuctionController::class, 'resolveDispute'])->name('disputes.resolve');
    Route::get('auction-bids/flagged', [AdminAuctionController::class, 'flaggedBids'])->name('flagged-bids');
});
