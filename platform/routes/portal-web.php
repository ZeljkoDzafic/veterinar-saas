<?php

use App\Http\Controllers\PortalWeb\ActionsController;
use App\Http\Controllers\PortalWeb\LoginController;
use App\Http\Controllers\PortalWeb\PagesController;
use App\Http\Controllers\PortalWeb\PwaController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
| Owner web portal (spec 007, ADR-0018), separate from the staff panel (/practice) and from the JSON
| API (/api/portal). Session login after a one-time code or registered password; the session proves an owner row, and every
| authenticated request applies the same owner-scoped RLS context as the API (ADR-0016).
*/
Route::prefix('moj-portal')->name('portal.')->middleware('portal.headers')->group(function () {
    // PWA files: no session, no cookies, no personal data.
    Route::withoutMiddleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])->group(function () {
        Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('manifest');
        Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('sw');
        Route::get('/offline', [PwaController::class, 'offline'])->name('offline');
    });

    // Login and session routes: the cross-practice phone lookup and audit insert use SystemContext
    // narrowly inside the controller; the request itself is not a system-role request.
    Route::group([], function () {
        Route::get('/prijava', [LoginController::class, 'form'])->name('login');
        Route::post('/registracija/kod', [LoginController::class, 'startRegistration'])->middleware('throttle:5,1,pw.enroll')->name('register.start');
        Route::post('/prijava/email', [LoginController::class, 'passwordLogin'])->middleware('throttle:10,1,pw.password')->name('password');
        Route::post('/prijava', [LoginController::class, 'sendCode'])->middleware('throttle:5,1,pw.login.send')->name('login.send');
        Route::get('/prijava/kod', [LoginController::class, 'codeForm'])->name('code');
        Route::post('/prijava/kod', [LoginController::class, 'verify'])->middleware('throttle:10,1,pw.login.verify')->name('login.verify');
        Route::get('/ambulanta', [LoginController::class, 'choose'])->name('choose');
        Route::post('/ambulanta', [LoginController::class, 'select'])->middleware('throttle:20,1,pw.choose.select')->name('choose.select');
        Route::post('/odjava', [LoginController::class, 'logout'])->name('logout');
        Route::get('/jezik/{lang}', [LoginController::class, 'locale'])->where('lang', '[A-Za-z-]{2,7}')->name('locale');
    });

    Route::middleware(['portal.web', 'throttle:120,1,pw.group'])->group(function () {
        Route::get('/', [PagesController::class, 'home'])->name('home');
        Route::get('/vise', [PagesController::class, 'more'])->name('more');
        Route::get('/registracija', [LoginController::class, 'register'])->name('register');
        Route::post('/registracija', [LoginController::class, 'savePassword'])->middleware('throttle:5,1,pw.register')->name('register.save');
        Route::get('/ljubimci', [PagesController::class, 'pets'])->name('pets');
        Route::get('/ljubimci/{id}', [PagesController::class, 'pet'])->whereNumber('id')->name('pet');
        Route::post('/ljubimci/{id}/profil', [ActionsController::class, 'ownerProfile'])->whereNumber('id')->middleware('throttle:20,1,pw.pet.owner')->name('pet.owner');
        Route::post('/ljubimci/{id}/fotografija', [ActionsController::class, 'ownerPhoto'])->whereNumber('id')->middleware('throttle:10,1,pw.pet.photo')->name('pet.photo');
        Route::get('/ljubimci/{id}/fotografija', [ActionsController::class, 'ownerPhotoShow'])->whereNumber('id')->name('pet.photo.show');
        Route::post('/ljubimci/{id}/qr', [ActionsController::class, 'profile'])->whereNumber('id')->middleware('throttle:10,1,pw.pet.profile')->name('pet.profile');
        Route::get('/nalazi/{id}', [PagesController::class, 'record'])->whereNumber('id')->name('record');
        Route::get('/zdravlje', [PagesController::class, 'health'])->name('health');
        Route::get('/gazdinstva', [PagesController::class, 'farms'])->name('farms');
        Route::get('/gazdinstva/{id}', [PagesController::class, 'farm'])->whereNumber('id')->name('farm');
        Route::get('/karence', [PagesController::class, 'withdrawals'])->name('withdrawals');
        Route::get('/uzorci', [PagesController::class, 'samples'])->name('samples');
        Route::get('/uzorci/{id}', [PagesController::class, 'sample'])->whereNumber('id')->name('sample');
        Route::get('/depoziti', [PagesController::class, 'depositsPackages'])->name('deposits');
        Route::get('/termini', [PagesController::class, 'appointments'])->name('appointments');
        Route::get('/termini/novi', [PagesController::class, 'bookingForm'])->name('booking');
        Route::post('/termini', [ActionsController::class, 'book'])->middleware('throttle:10,1,pw.appointments.store')->name('appointments.store');
        Route::post('/termini/{id}/otkazi', [ActionsController::class, 'cancel'])->whereNumber('id')->middleware('throttle:10,1,pw.appointments.cancel')->name('appointments.cancel');
        Route::get('/termini/{id}/kalendar', [ActionsController::class, 'ics'])->whereNumber('id')->name('appointments.ics');
        Route::get('/dokumenti', [PagesController::class, 'documents'])->name('documents');
        Route::get('/dokumenti/{id}/preuzmi', [ActionsController::class, 'download'])->whereNumber('id')->middleware('throttle:30,1,pw.documents.download')->name('documents.download');
        Route::get('/podsjetnici', [PagesController::class, 'reminders'])->name('reminders');
        Route::get('/obavjestenja', [PagesController::class, 'notifications'])->name('notifications');
        Route::post('/obavjestenja/{id}/procitano', [ActionsController::class, 'read'])->whereNumber('id')->name('notifications.read');
        Route::get('/saglasnosti', [PagesController::class, 'consents'])->name('consents');
        Route::post('/saglasnosti/dijeli', [ActionsController::class, 'shareRecord'])->middleware('throttle:10,1,pw.consents.share')->name('consents.share');
        Route::post('/saglasnosti/{id}/povuci', [ActionsController::class, 'revokeConsent'])->whereNumber('id')->name('consents.revoke');
        Route::post('/saglasnosti/marketing/{purpose}', [ActionsController::class, 'marketing'])->where('purpose', '[a-z_]+')->name('consents.marketing');
        Route::get('/kanali', [PagesController::class, 'channels'])->name('channels');
        Route::post('/kanali/{channel}', [ActionsController::class, 'linkChannel'])->where('channel', '[a-z]+')->middleware('throttle:10,1,pw.channels.link')->name('channels.link');
        Route::delete('/kanali/{channel}', [ActionsController::class, 'unlinkChannel'])->where('channel', '[a-z]+')->name('channels.unlink');
        Route::get('/omiljeno', [PagesController::class, 'favorites'])->name('favorites');
        Route::post('/omiljeno', [ActionsController::class, 'favorite'])->middleware('throttle:30,1,pw.favorites.add')->name('favorites.add');
        Route::delete('/omiljeno/{id}', [ActionsController::class, 'unfavorite'])->whereNumber('id')->name('favorites.remove');
        Route::get('/izgubljeni', [PagesController::class, 'lost'])->name('lost');
        Route::post('/izgubljeni', [ActionsController::class, 'reportLost'])->middleware('throttle:10,1,pw.lost.store')->name('lost.store');
        Route::post('/izgubljeni/{id}/fotografija', [ActionsController::class, 'lostPhoto'])->whereNumber('id')->middleware('throttle:10,1,pw.lost.photo')->name('lost.photo');
        Route::delete('/izgubljeni/{id}/fotografija', [ActionsController::class, 'removeLostPhoto'])->whereNumber('id')->name('lost.photo.remove');
        Route::post('/izgubljeni/{id}/zatvori', [ActionsController::class, 'resolveLost'])->whereNumber('id')->name('lost.resolve');
        Route::get('/podaci', [PagesController::class, 'data'])->name('data');
        Route::get('/podaci/izvoz', [ActionsController::class, 'export'])->middleware('throttle:6,1,pw.data.export')->name('data.export');
    });
});
