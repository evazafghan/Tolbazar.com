<?php

use App\Modules\Search\Http\Controllers\BrowseController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1,browse')->group(function () {
    Route::get('products', [BrowseController::class, 'index'])->name('products.index');
    Route::get('products/{product}', [BrowseController::class, 'show'])->name('products.show');
    Route::get('stores/{slug}/products', [BrowseController::class, 'store'])->name('stores.products');
});
// Enquiry-only listings: store phone numbers for signed-in customers (limited to deter scraping).
Route::middleware(['authenticated', 'throttle:30,60,product-contact'])
    ->get('products/{product}/contact', [BrowseController::class, 'contact'])->name('products.contact');
