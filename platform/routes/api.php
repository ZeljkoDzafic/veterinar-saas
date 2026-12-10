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

Route::prefix('public')->group(function () {
    // Directory
    Route::get('/practices', [DirectoryController::class, 'index']);
    Route::get('/practices/{slug}', [DirectoryController::class, 'show']);
    Route::get('/practices/{slug}/services', [DirectoryController::class, 'services']);
    Route::get('/species', [DirectoryController::class, 'species']);
    Route::get('/emergency-numbers', [DirectoryController::class, 'emergencyNumbers']);

    // Emergency
    Route::post('/emergency', [EmergencyController::class, 'create']);
    Route::get('/emergency/nearby', [EmergencyController::class, 'nearby']);
    Route::get('/emergency/{id}', [EmergencyController::class, 'status']);

    // Booking
    Route::prefix('{slug}/booking')->group(function () {
        Route::get('/slots', [BookingController::class, 'availableSlots']);
        Route::post('/appointments', [BookingController::class, 'create']);
        Route::get('/my-appointments', [BookingController::class, 'myAppointments'])
            ->middleware('auth:sanctum');
    });
});

Route::prefix('portal')->middleware('auth:sanctum')->group(function () {
    Route::post('/auth/otp/send', [AuthController::class, 'sendOtp']);
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);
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

Route::prefix('webhooks')->group(function () {
    Route::post('/payments/stripe', [PaymentWebhookController::class, 'stripe']);
    Route::post('/payments/paypal', [PaymentWebhookController::class, 'paypal']);
    Route::any('/messaging/whatsapp', [MessagingWebhookController::class, 'whatsapp']);
    Route::any('/messaging/viber', [MessagingWebhookController::class, 'viber']);
    Route::any('/messaging/sms', [MessagingWebhookController::class, 'sms']);
});
