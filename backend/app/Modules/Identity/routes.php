<?php

use App\Modules\Identity\Http\Controllers\AddressController;
use App\Modules\Identity\Http\Controllers\AdminUserController;
use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\MeController;
use App\Modules\Identity\Http\Controllers\PushTokenController;
use App\Modules\Identity\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

// Public. Abuse limits live in OtpService / AuthController; the edge also rate-limits /auth.
Route::prefix('auth')->group(function () {
    Route::post('otp/request', [AuthController::class, 'requestOtp'])->name('auth.otp.request');
    Route::post('otp/verify', [AuthController::class, 'verifyOtp'])->name('auth.otp.verify');
    Route::post('password/login', [AuthController::class, 'passwordLogin'])->name('auth.password.login');
    Route::post('two-factor/verify', [AuthController::class, 'verifyTwoFactor'])->name('auth.two_factor.verify');
});

// Any signed-in app.
Route::middleware('authenticated')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::post('auth/logout-all', [AuthController::class, 'logoutAll'])->name('auth.logout_all');

    Route::get('me', [MeController::class, 'show'])->name('me.show');
    Route::patch('me', [MeController::class, 'update'])->name('me.update');
    Route::post('me/phone/otp', [MeController::class, 'requestPhoneChange'])->middleware('throttle:10,60,phone-change-otp')->name('me.phone.otp');
    Route::post('me/phone', [MeController::class, 'confirmPhoneChange'])->name('me.phone.update');
    Route::put('me/password', [MeController::class, 'updatePassword'])->middleware('throttle:10,60,password-change')->name('me.password.update');

    Route::get('me/sessions', [SessionController::class, 'index'])->name('me.sessions.index');
    Route::delete('me/sessions/{session}', [SessionController::class, 'destroy'])->name('me.sessions.destroy');
    Route::post('me/push-tokens', [PushTokenController::class, 'store'])->name('me.push_tokens.store');
});

// Customer apps only.
Route::middleware(['authenticated', 'abilities:customer:*'])->group(function () {
    Route::get('me/addresses', [AddressController::class, 'index'])->name('me.addresses.index');
    Route::post('me/addresses', [AddressController::class, 'store'])->name('me.addresses.store');
    Route::get('me/addresses/{address}', [AddressController::class, 'show'])->name('me.addresses.show');
    Route::patch('me/addresses/{address}', [AddressController::class, 'update'])->name('me.addresses.update');
    Route::delete('me/addresses/{address}', [AddressController::class, 'destroy'])->name('me.addresses.destroy');
});

// Staff (ADMIN_DASHBOARD.md §3).
Route::middleware(['authenticated', 'abilities:admin:*'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('me', [AdminUserController::class, 'me'])->middleware('permission:dashboard.view')->name('me');
    Route::middleware('permission:users.manage')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [AdminUserController::class, 'index'])->name('index');
        Route::get('{user}', [AdminUserController::class, 'show'])->name('show');
        Route::post('{user}/suspend', [AdminUserController::class, 'suspend'])->name('suspend');
        Route::post('{user}/reinstate', [AdminUserController::class, 'reinstate'])->name('reinstate');
    });
    Route::put('users/{user}/roles', [AdminUserController::class, 'roles'])->middleware('permission:roles.manage')->name('users.roles');
});
