<?php

use App\Modules\Cart\Http\Controllers\CartController;
use App\Modules\Cart\Http\Controllers\WishlistController;
use App\Modules\Cart\Http\Middleware\OptionalCustomer;
use Illuminate\Support\Facades\Route;

Route::middleware([OptionalCustomer::class, 'throttle:240,1,cart'])->prefix('cart')->name('cart.')->group(function () {
    Route::post('/', [CartController::class, 'create'])->middleware('throttle:30,60,cart-create')->name('create');
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::put('items/{offer}', [CartController::class, 'setItem'])->name('items.set');
    Route::delete('items/{offer}', [CartController::class, 'removeItem'])->name('items.remove');
    Route::delete('items', [CartController::class, 'clear'])->name('clear');
    Route::post('merge', [CartController::class, 'merge'])->name('merge');
});

Route::middleware(['authenticated', 'abilities:customer:*'])->prefix('me/wishlist')->name('wishlist.')->group(function () {
    Route::get('/', [WishlistController::class, 'index'])->name('index');
    Route::put('{offer}', [WishlistController::class, 'store'])->name('store');
    Route::delete('{offer}', [WishlistController::class, 'destroy'])->name('destroy');
});
