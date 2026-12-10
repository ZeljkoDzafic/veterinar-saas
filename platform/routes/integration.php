<?php

use App\Domain\Integration\ApiKeyService;
use App\Http\Controllers\Api\Integration\IntegrationController;
use App\Http\Middleware\AuthenticateApiKey;
use Illuminate\Support\Facades\Route;

// Integracioni API ambulante: autentikacija API ključem (`mvk.<ambulanta>.<id>.<tajna>`), ne Sanctum
// tokenom i ne sesijom. Ključ vezuje zahtjev za JEDNU ambulantu; rate limit je po ključu, a throttle
// po IP-u usporava pogađanje ključeva. Učitava se iz routes/api.php. Ugovor: contracts/openapi.yaml.
Route::middleware('throttle:120,1')->prefix('integration')->name('integration.')->group(function (): void {
    Route::get('/practice', [IntegrationController::class, 'practice'])
        ->middleware(AuthenticateApiKey::class.':'.ApiKeyService::SCOPE_PRACTICE)->name('practice');
    Route::get('/appointments', [IntegrationController::class, 'appointments'])
        ->middleware(AuthenticateApiKey::class.':'.ApiKeyService::SCOPE_APPOINTMENTS)->name('appointments');
});
