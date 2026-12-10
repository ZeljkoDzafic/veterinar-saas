<?php

use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\ConsentController;
use App\Http\Controllers\Portal\RecordsController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\DirectoryController;
use App\Http\Controllers\Public\EmergencyController;
use App\Http\Controllers\Webhooks\MessagingWebhookController;
use App\Http\Controllers\Webhooks\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->middleware(['no.query.coordinates', 'throttle:60,1'])->group(function () {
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
    });

    // Booking: tenant context comes from the practice slug, RLS confines it to that organization.
    Route::prefix('{slug}/booking')->middleware('public.tenant')->group(function () {
        Route::get('/slots', [BookingController::class, 'availableSlots']);
        Route::post('/appointments', [BookingController::class, 'create']);
        Route::get('/my-appointments', [BookingController::class, 'myAppointments'])
            ->middleware('auth:sanctum');
    });
});

// OTP login must be reachable without a token (it is how a token is obtained).
Route::prefix('portal/auth/otp')->middleware('public.system')->group(function () {
    Route::post('/send', [AuthController::class, 'sendOtp'])->middleware('throttle:5,1');
    Route::post('/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
});

Route::prefix('portal')->middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Records
    Route::get('/animals', [RecordsController::class, 'animals']);
    Route::get('/animals/{animalId}', [RecordsController::class, 'animal']);
    Route::get('/animals/{animalId}/records', [RecordsController::class, 'animalRecords']);
    Route::get('/records/{recordId}', [RecordsController::class, 'clinicalRecord']);
    Route::get('/vaccinations', [RecordsController::class, 'vaccinations']);
    Route::get('/medications', [RecordsController::class, 'medications']);
    Route::get('/lab-results', [RecordsController::class, 'labResults']);

    // Consent
    Route::get('/consents', [ConsentController::class, 'index']);
    Route::post('/consents', [ConsentController::class, 'grant']);
    Route::post('/consents/{id}/revoke', [ConsentController::class, 'revoke']);
    Route::get('/data-sharing-requests', [ConsentController::class, 'dataSharingRequests']);
});

// Webhooks: signature verified inside each controller BEFORE any processing; unset secret = 503.
Route::prefix('webhooks')->middleware('throttle:300,1')->group(function () {
    Route::post('/payments/stripe', [PaymentWebhookController::class, 'stripe']);
    Route::post('/payments/paypal', [PaymentWebhookController::class, 'paypal']);
    Route::match(['get', 'post'], '/messaging/whatsapp', [MessagingWebhookController::class, 'whatsapp']);
    Route::post('/messaging/viber', [MessagingWebhookController::class, 'viber']);
    Route::post('/messaging/sms', [MessagingWebhookController::class, 'sms']);
});

// Integracioni API ambulante (API ključ). Samostalan fajl da ne smeta izmjenama auth ruta.
require __DIR__.'/integration.php';
