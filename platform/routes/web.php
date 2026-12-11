<?php

use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\OrganizationSwitchController;
use App\Http\Controllers\Public\ApiDocsController;
use App\Http\Controllers\Public\MarketingUnsubscribeController;
use App\Http\Controllers\Public\OwnerRequestController;
use App\Http\Controllers\Public\PetProfileController;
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

// Brisanje i izvoz naloga vlasnika: javna stranica bez prijave, isti odgovor za svaku adresu,
// jednokratan potpisan link; posljedicu ima tek POST (GET samo prikazuje stranicu).
Route::prefix('vlasnik/zahtjev')->name('owner-request.')->group(function () {
    Route::get('/', [OwnerRequestController::class, 'form'])->name('form');
    Route::post('/', [OwnerRequestController::class, 'submit'])->middleware('throttle:5,1')->name('submit');
    Route::get('/{token}', [OwnerRequestController::class, 'show'])->middleware(['signed', 'throttle:20,1'])->name('show');
    Route::post('/{token}', [OwnerRequestController::class, 'execute'])->middleware(['signed', 'throttle:10,1'])->name('execute');
    Route::post('/{token}/otkazi', [OwnerRequestController::class, 'cancel'])->middleware(['signed', 'throttle:10,1'])->name('cancel');
});

// Odjava iz marketinške poruke: potpisan link, posljedicu ima tek POST.
Route::prefix('odjava')->name('marketing.unsubscribe.')->group(function () {
    Route::get('/{organization}/{consent}', [MarketingUnsubscribeController::class, 'show'])->middleware(['signed', 'throttle:30,1'])->whereNumber(['organization', 'consent'])->name('show');
    Route::post('/{organization}/{consent}', [MarketingUnsubscribeController::class, 'revoke'])->middleware(['signed', 'throttle:20,1'])->whereNumber(['organization', 'consent'])->name('revoke');
});

// Javni profil ljubimca iz QR koda (spec 006): minimum podataka, token umjesto ID-a, bez keša.
Route::get('/pet/{token}', [PetProfileController::class, 'page'])
    ->where('token', '[0-9a-f]{48}')
    ->middleware(['public.system', 'throttle:20,1'])
    ->name('public.pet-profile');

// Javna API dokumentacija generisana iz OpenAPI ugovora.
Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('public.api-docs');
Route::get('/api-docs/openapi.yaml', [ApiDocsController::class, 'contract'])->name('public.api-docs.contract');
