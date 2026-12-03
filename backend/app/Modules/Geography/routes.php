<?php

use App\Modules\Geography\Http\Controllers\ProvinceController;
use Illuminate\Support\Facades\Route;

Route::get('geo/provinces', [ProvinceController::class, 'index'])->name('geo.provinces.index');
