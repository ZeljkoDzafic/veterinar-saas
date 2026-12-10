<?php

use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\OrganizationSwitchController;
use Illuminate\Support\Facades\Route;

// Branded landing page; staff sign in at /practice.
Route::view('/', 'welcome')->name('home');

// Active organization selection: limited to the caller's own memberships (A-01).
Route::post('/organizations/switch', OrganizationSwitchController::class)
    ->middleware(['auth', 'mfa', 'tenant', 'throttle:30,1'])
    ->name('organizations.switch');

// Staff second factor (A-04): email code, optional TOTP. Exempt from the 'mfa' gate itself.
Route::middleware(['web', 'auth', 'tenant'])->prefix('mfa')->name('mfa.')->group(function () {
    Route::get('/challenge', [MfaController::class, 'challenge'])->name('challenge');
    Route::post('/challenge', [MfaController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
    Route::post('/resend', [MfaController::class, 'resend'])->middleware('throttle:3,1')->name('resend');
    Route::get('/totp', [MfaController::class, 'totpSetup'])->middleware('mfa')->name('totp');
    Route::post('/totp', [MfaController::class, 'totpConfirm'])->middleware(['mfa', 'throttle:10,1'])->name('totp.confirm');
});
