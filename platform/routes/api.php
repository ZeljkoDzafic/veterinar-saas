<?php

use App\Http\Controllers\Portal\AppointmentController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\BannersController;
use App\Http\Controllers\Portal\BookingController as PortalBookingController;
use App\Http\Controllers\Portal\ChannelsController;
use App\Http\Controllers\Portal\ConsentController;
use App\Http\Controllers\Portal\DepositsPackagesController;
use App\Http\Controllers\Portal\FavoritesController;
use App\Http\Controllers\Portal\LivestockController;
use App\Http\Controllers\Portal\LostPetController as PortalLostPetController;
use App\Http\Controllers\Portal\OwnerExtrasController;
use App\Http\Controllers\Portal\OwnerPetProfileController;
use App\Http\Controllers\Portal\PetProfileController as PortalPetProfileController;
use App\Http\Controllers\Portal\RecordsController;
use App\Http\Controllers\Portal\SamplesController;
use App\Http\Controllers\Public\BannerController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\CalendarFeedController;
use App\Http\Controllers\Public\DirectoryController;
use App\Http\Controllers\Public\DirectoryProfileApiController;
use App\Http\Controllers\Public\EmergencyController;
use App\Http\Controllers\Public\LostPetController;
use App\Http\Controllers\Public\OwnerRequestController;
use App\Http\Controllers\Public\PetProfileController;
use App\Http\Controllers\Public\RedFlagsController;
use App\Http\Controllers\Webhooks\ChannelWebhookController;
use App\Http\Controllers\Webhooks\MessagingWebhookController;
use App\Http\Controllers\Webhooks\PaymentWebhookController;
use App\Http\Controllers\Webhooks\SubscriptionPaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->middleware(['no.query.coordinates', 'throttle:60,1'])->group(function () {
    // Static, informational list of triage red flags (no database, no personal data).
    Route::get('/triage/red-flags', [RedFlagsController::class, 'index']);

    // VD-08: imenik ustanova u BiH (globalna tabela, RLS propušta samo active/claimed profile).
    Route::get('/directory', [DirectoryProfileApiController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/directory/{slug}', [DirectoryProfileApiController::class, 'show'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1');

    // Brisanje/izvoz naloga iz aplikacije: isti tok i isti neutralan odgovor kao web obrazac /vlasnik/zahtjev (PD-01).
    // NIJE u sistemskoj ulozi: servis sam sužava pristup (OrganizationRunner), kao web obrazac.
    Route::post('/owner-requests', [OwnerRequestController::class, 'submitFromApp'])->middleware('throttle:5,1');

    // Directory + emergency are cross-tenant by design: system role, allow-listed responses only.
    Route::middleware('public.system')->group(function () {
        Route::get('/practices', [DirectoryController::class, 'index']);
        // Geo search: the visitor's position goes in the POST body, never in the URL (A-12).
        Route::post('/practices/search', [DirectoryController::class, 'search'])->middleware('throttle:30,1');
        Route::get('/practices/{slug}', [DirectoryController::class, 'show']);
        Route::get('/practices/{slug}/services', [DirectoryController::class, 'services']);
        Route::get('/species', [DirectoryController::class, 'species']);
        Route::get('/emergency-numbers', [DirectoryController::class, 'emergencyNumbers']);

        // Emergency: the status is addressed by an unguessable token, never by row id (A-05).
        Route::post('/emergency', [EmergencyController::class, 'create'])->middleware('throttle:10,1');
        Route::post('/emergency/nearby', [EmergencyController::class, 'nearby'])->middleware('throttle:30,1');
        Route::get('/emergency/{token}', [EmergencyController::class, 'status'])
            ->where('token', '[A-Za-z0-9]{48}')
            ->middleware('throttle:20,1');

        // Izgubljeni ljubimci i QR profil (spec 006): allow-lista bez podataka vlasnika, bez koordinata.
        Route::get('/lost-pets', [LostPetController::class, 'index'])->middleware('throttle:30,1');
        Route::post('/lost-pets/lookup', [LostPetController::class, 'lookupByChip'])->middleware('throttle:10,1,lostpet.chip');
        Route::get('/lost-pets/{publicId}', [LostPetController::class, 'show'])->middleware('throttle:30,1');
        Route::get('/lost-pets/{publicId}/photo', [LostPetController::class, 'photo'])->middleware('throttle:60,1');
        Route::get('/pet-profiles/{token}', [PetProfileController::class, 'json'])
            ->where('token', '[0-9a-f]{48}')
            ->middleware('throttle:20,1');
    });

    // Promo baneri: kontekst ambulante iz slug-a (spec 006).
    Route::get('/{slug}/banners', [BannerController::class, 'index'])->middleware('public.tenant');

    // Booking: tenant context comes from the practice slug, RLS confines it to that organization.
    Route::prefix('{slug}/booking')->middleware('public.tenant')->group(function () {
        Route::get('/slots', [BookingController::class, 'availableSlots']);
        Route::post('/appointments', [BookingController::class, 'create'])->middleware('throttle:10,1');
        Route::post('/waitlist', [BookingController::class, 'joinWaitlist'])->middleware('throttle:5,1');
        Route::get('/my-appointments', [BookingController::class, 'myAppointments'])
            ->middleware(['auth:portal', 'portal.owner']);
    });
});

// Staff calendar feed: the URL token IS the credential (hashed at rest, rotatable), throttled, no-store.
Route::get('calendar/{token}.ics', [CalendarFeedController::class, 'show'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:30,1');

// OTP login must be reachable without a token (it is how a token is obtained).
Route::prefix('portal/auth/otp')->middleware('public.system')->group(function () {
    Route::post('/send', [AuthController::class, 'sendOtp'])->middleware('throttle:5,1');
    Route::post('/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
});

// Owner portal (A-10, A-15). `auth:portal` accepts ONLY a bearer token whose tokenable is an Owner
// row (guard provider `owners`; a staff user's token is refused); `portal.owner` re-checks the
// token abilities and the owner on every request and sets the owner-scoped RLS context.
Route::prefix('portal')->middleware(['auth:portal', 'portal.owner', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Records (read-only, own data)
    Route::get('/animals', [RecordsController::class, 'animals']);
    Route::get('/animals/{animalId}', [RecordsController::class, 'animal']);
    Route::get('/animals/{animalId}/records', [RecordsController::class, 'animalRecords']);
    Route::get('/records/{recordId}', [RecordsController::class, 'clinicalRecord']);
    Route::get('/vaccinations', [RecordsController::class, 'vaccinations']);
    Route::get('/medications', [RecordsController::class, 'medications']);
    Route::get('/lab-results', [RecordsController::class, 'labResults']);
    Route::get('/export', [RecordsController::class, 'export'])->middleware('throttle:6,1');

    // Appointments (own): list, self-cancel, ICS
    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::post('/appointments/{id}/cancel', [AppointmentController::class, 'cancel']);
    // Zakazivanje prijavljenog vlasnika (spec 006): slobodni termini po usluzi/veterinaru + rezervacija.
    Route::get('/booking/services', [PortalBookingController::class, 'services']);
    Route::get('/booking/practitioners', [PortalBookingController::class, 'practitioners']);
    Route::get('/booking/slots', [PortalBookingController::class, 'slots']);
    Route::post('/appointments', [PortalBookingController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/appointments/{id}/ics', [AppointmentController::class, 'ics']);

    // Pet owner extras: weight, deworming, documents, reminders, notifications, push devices
    Route::get('/animals/{animalId}/weights', [OwnerExtrasController::class, 'weights']);
    Route::get('/dewormings', [OwnerExtrasController::class, 'dewormings']);
    Route::get('/documents', [OwnerExtrasController::class, 'documents']);
    Route::get('/documents/{id}/download', [OwnerExtrasController::class, 'downloadDocument']);
    Route::get('/reminders', [OwnerExtrasController::class, 'reminders']);
    Route::get('/notifications', [OwnerExtrasController::class, 'notifications']);
    Route::post('/notifications/{id}/read', [OwnerExtrasController::class, 'markRead']);
    Route::post('/devices', [OwnerExtrasController::class, 'registerDevice']);
    Route::delete('/devices', [OwnerExtrasController::class, 'unregisterDevice']);

    // Livestock owner: farms, herds, animals (ear tags), health and reproductive events, withdrawal periods
    Route::get('/farms', [LivestockController::class, 'farms']);
    Route::get('/farms/{farmId}/animals', [LivestockController::class, 'animals']);
    Route::get('/farms/{farmId}/health-events', [LivestockController::class, 'healthEvents']);
    Route::get('/farms/{farmId}/reproductive-events', [LivestockController::class, 'reproductiveEvents']);
    Route::get('/withdrawals', [LivestockController::class, 'withdrawals']);

    // Depoziti i paketi (E-02): samo čitanje vlastitih redova, 404 dok `deposits_packages` nije uključen.
    Route::get('/deposits', [DepositsPackagesController::class, 'deposits']);
    Route::get('/packages', [DepositsPackagesController::class, 'packages']);

    // Samples / lab (released by the veterinarian)
    Route::get('/samples', [SamplesController::class, 'index']);
    Route::get('/samples/{id}', [SamplesController::class, 'show']);

    // Consent: sharing the record with another practice, marketing messages
    // Mobilne stavke (spec 006): omiljeno, izgubljeni ljubimac, QR profil, baneri.
    Route::get('/favorites', [FavoritesController::class, 'index']);
    Route::post('/favorites', [FavoritesController::class, 'store'])->middleware('throttle:30,1');
    Route::delete('/favorites/{id}', [FavoritesController::class, 'destroy']);
    Route::get('/lost-pets', [PortalLostPetController::class, 'index']);
    Route::post('/lost-pets', [PortalLostPetController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/lost-pets/{id}/resolve', [PortalLostPetController::class, 'resolve']);
    Route::post('/lost-pets/{id}/photo', [PortalLostPetController::class, 'photo'])->middleware('throttle:10,1');
    Route::delete('/lost-pets/{id}/photo', [PortalLostPetController::class, 'removePhoto']);
    // TB-14 (ADR-0023): the owner's own part of the pet profile (nickname, notes, contact preferences, photo).
    Route::get('/animals/{animalId}/profile', [OwnerPetProfileController::class, 'show']);
    Route::put('/animals/{animalId}/profile', [OwnerPetProfileController::class, 'update']);
    Route::get('/animals/{animalId}/profile/photo', [OwnerPetProfileController::class, 'photo']);
    Route::post('/animals/{animalId}/profile/photo', [OwnerPetProfileController::class, 'storePhoto'])->middleware('throttle:10,1');
    Route::delete('/animals/{animalId}/profile/photo', [OwnerPetProfileController::class, 'removePhoto']);
    Route::get('/animals/{animalId}/public-profile', [PortalPetProfileController::class, 'show']);
    Route::put('/animals/{animalId}/public-profile', [PortalPetProfileController::class, 'update']);
    Route::post('/animals/{animalId}/public-profile/rotate', [PortalPetProfileController::class, 'rotate'])->middleware('throttle:10,1');
    Route::delete('/animals/{animalId}/public-profile', [PortalPetProfileController::class, 'destroy']);
    Route::get('/banners', [BannersController::class, 'index']);

    Route::get('/consents', [ConsentController::class, 'index']);
    Route::post('/animals/{animalId}/shares', [ConsentController::class, 'shareRecord']);
    Route::post('/consents/{id}/revoke', [ConsentController::class, 'revoke']);
    Route::get('/marketing-consents', [ConsentController::class, 'marketing']);
    Route::post('/marketing-consents/{purpose}', [ConsentController::class, 'grantMarketing']);
    Route::post('/marketing-consents/{purpose}/revoke', [ConsentController::class, 'revokeMarketing']);
    Route::get('/data-sharing-requests', [ConsentController::class, 'dataSharingRequests']);

    // C-12: the owner links / unlinks a chat channel (Telegram, Viber, WhatsApp); one-time deep link, consent follows.
    Route::get('/channels', [ChannelsController::class, 'index']);
    Route::post('/channels/{channel}/link', [ChannelsController::class, 'link'])->where('channel', '[a-z]+')->middleware('throttle:10,1');
    Route::delete('/channels/{channel}', [ChannelsController::class, 'unlink'])->where('channel', '[a-z]+');
});

// Webhooks: signature verified inside each controller BEFORE any processing; unset secret = 503.
Route::prefix('webhooks')->middleware('throttle:300,1')->group(function () {
    Route::post('/payments/stripe', [PaymentWebhookController::class, 'stripe']);
    Route::post('/payments/paypal', [PaymentWebhookController::class, 'paypal']);
    // Naplata pretplate platforme (monri, stripe): potpis nad sirovim tijelom, idempotentno (docs/PAYMENTS.md).
    Route::post('/subscription-payments/{driver}', SubscriptionPaymentWebhookController::class);
    Route::match(['get', 'post'], '/messaging/whatsapp', [MessagingWebhookController::class, 'whatsapp']);
    Route::post('/messaging/viber', [MessagingWebhookController::class, 'viber']);
    Route::post('/messaging/sms', [MessagingWebhookController::class, 'sms']);
    // Chat channels (spec 008): Telegram / Viber / WhatsApp link + STOP. Signature verified, idempotent.
    Route::match(['get', 'post'], '/channels/{channel}', [ChannelWebhookController::class, 'receive'])->whereIn('channel', ['telegram', 'viber', 'whatsapp']);
});

// Integracioni API ambulante (API ključ). Samostalan fajl da ne smeta izmjenama auth ruta.
require __DIR__.'/integration.php';
