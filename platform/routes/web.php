<?php

use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Billing\SubscriptionPaymentController;
use App\Http\Controllers\OrganizationSwitchController;
use App\Http\Controllers\Public\ApiDocsController;
use App\Http\Controllers\Public\DirectoryPageController;
use App\Http\Controllers\Public\HowItWorksController;
use App\Http\Controllers\Public\LegalPageController;
use App\Http\Controllers\Public\MarketingUnsubscribeController;
use App\Http\Controllers\Public\OwnerRequestController;
use App\Http\Controllers\Public\PetProfileController;
use App\Http\Controllers\Public\PricingController;
use App\Support\Legal\LegalPages;
use Illuminate\Support\Facades\Route;

// Branded landing page; staff sign in at /practice.
Route::view('/', 'welcome')->name('home');

// Javna stranica "Kako radi": koraci sa ekranima za ordinaciju i za vlasnika, video uputstvo, FAQ.
Route::get('/kako-radi', HowItWorksController::class)->name('how-it-works');

// Javni cjenovnik: cijene iz config/pricing.php (null = "Cijena na upit"), limiti iz config/plans.php.
Route::get('/cijene', PricingController::class)->name('pricing');
// Javne pravne stranice (ujednačene rute u svih šest proizvoda; docs/LEGAL.md).
foreach (LegalPages::PATHS as $legalKey => $legalPath) {
    Route::get('/'.$legalPath, [LegalPageController::class, 'show'])->defaults('page', $legalKey)->name('legal.'.$legalKey);
}
Route::post('/'.LegalPages::PATHS['request'], [LegalPageController::class, 'submitRequest'])->middleware('throttle:5,10')->name('legal.request.submit');

// Naplata pretplate platforme (PAYMENTS_DRIVER, docs/PAYMENTS.md): nalog za uplatu otvara samo prijavljeni org_admin; povratak sa procesora nije dokaz uplate.
Route::middleware(['web', 'auth', 'tenant'])->prefix('billing/pretplata')->name('billing.payments.')->group(function () {
    Route::get('/placanje/{plan}', [SubscriptionPaymentController::class, 'start'])->name('start');
    Route::get('/nalog/{payment}', [SubscriptionPaymentController::class, 'show'])->whereNumber('payment')->name('show');
    Route::get('/rezultat/{outcome}', [SubscriptionPaymentController::class, 'result'])->whereIn('outcome', ['success', 'cancelled'])->name('result');
});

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

// Javni imenik veterinarskih ustanova u BiH (nepreuzeti profili, preuzimanje, ispravke).
Route::get('/robots.txt', [DirectoryPageController::class, 'robots'])->name('robots');
Route::prefix('imenik')->name('directory.')->group(function () {
    Route::get('/', [DirectoryPageController::class, 'index'])->name('index');
    Route::get('/kucni-ljubimci', [DirectoryPageController::class, 'pets'])->name('pets');
    Route::get('/poljoprivrednici', [DirectoryPageController::class, 'farmers'])->name('farmers');
    Route::get('/dodaj', [DirectoryPageController::class, 'add'])->name('add');
    Route::get('/sitemap.xml', [DirectoryPageController::class, 'sitemap'])->name('sitemap');
    Route::get('/grad/{city}', [DirectoryPageController::class, 'city'])->where('city', '[a-z0-9-]+')->name('city');
    Route::get('/preuzimanje/{claim}', [DirectoryPageController::class, 'claimStatus'])->middleware(['signed', 'throttle:30,1'])->whereNumber('claim')->name('claim.status');
    Route::post('/preuzimanje/{claim}', [DirectoryPageController::class, 'claimVerify'])->middleware(['signed', 'throttle:10,1'])->whereNumber('claim')->name('claim.verify');
    Route::get('/{slug}', [DirectoryPageController::class, 'show'])->name('show');
    Route::get('/{slug}/preuzmi', [DirectoryPageController::class, 'claimForm'])->name('claim');
    Route::post('/{slug}/preuzmi', [DirectoryPageController::class, 'claimSubmit'])->middleware('throttle:5,10')->name('claim.submit');
    Route::get('/{slug}/ispravka', [DirectoryPageController::class, 'correctionForm'])->name('correction');
    Route::post('/{slug}/ispravka', [DirectoryPageController::class, 'correctionSubmit'])->middleware('throttle:5,10')->name('correction.submit');
});

// Owner web portal (spec 007, ADR-0018).
require __DIR__.'/portal-web.php';
