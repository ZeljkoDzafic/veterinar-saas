<?php

use App\Http\Controllers\Public\ApiDocsController;
use App\Http\Controllers\Public\MarketingUnsubscribeController;
use App\Http\Controllers\Public\OwnerRequestController;
use Illuminate\Support\Facades\Route;

// Branded landing page; staff sign in at /practice.
Route::view('/', 'welcome')->name('home');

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

// Javna API dokumentacija generisana iz OpenAPI ugovora.
Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('public.api-docs');
Route::get('/api-docs/openapi.yaml', [ApiDocsController::class, 'contract'])->name('public.api-docs.contract');
