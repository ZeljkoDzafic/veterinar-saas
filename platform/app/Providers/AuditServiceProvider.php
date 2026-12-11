<?php

namespace App\Providers;

use App\Http\Middleware\RequireStaffMfa;
use App\Models\AnesthesiaRecord;
use App\Models\Animal;
use App\Models\AnimalPublicProfile;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Consent;
use App\Models\DataSharingRequest;
use App\Models\Document;
use App\Models\Encounter;
use App\Models\Farm;
use App\Models\HerdAnimal;
use App\Models\HerdHealthEvent;
use App\Models\HospitalizationRecord;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\LabSample;
use App\Models\LostPetReport;
use App\Models\Medication;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\PromoBanner;
use App\Models\ReproductiveEvent;
use App\Models\SurgeryRecord;
use App\Models\Vaccination;
use App\Models\VaccinationCertificate;
use App\Models\VitalSign;
use App\Models\Warehouse;
use App\Models\WithdrawalConfirmation;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\ChangeAuditObserver;
use App\Support\Audit\ReadAuditAggregator;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    /** Models whose creation/change/deletion is audited (field names only). */
    public const CHANGE_AUDITED = [
        Owner::class, Animal::class, Encounter::class, ClinicalRecord::class, AnesthesiaRecord::class,
        SurgeryRecord::class, HospitalizationRecord::class, Medication::class, VitalSign::class,
        LabResult::class, Vaccination::class, VaccinationCertificate::class, Consent::class,
        DataSharingRequest::class, Document::class, Invoice::class, Payment::class, InventoryMovement::class,
        LabSample::class, HerdAnimal::class, HerdHealthEvent::class,
        ReproductiveEvent::class, Farm::class, WithdrawalConfirmation::class,
        Warehouse::class, Appointment::class,
        LostPetReport::class, AnimalPublicProfile::class, PromoBanner::class,
    ];

    /** Models whose reads (patient file access) are audited, aggregated per request. */
    public const READ_AUDITED = [
        Owner::class, Animal::class, Encounter::class, ClinicalRecord::class, AnesthesiaRecord::class,
        SurgeryRecord::class, HospitalizationRecord::class, Medication::class, VitalSign::class,
        LabResult::class, Vaccination::class, Document::class, LabSample::class,
    ];

    public function register(): void
    {
        $this->app->scoped(ReadAuditAggregator::class);
        $this->app->scoped(AuditLogger::class);
    }

    public function boot(): void
    {
        foreach (self::CHANGE_AUDITED as $model) {
            $model::observe(ChangeAuditObserver::class);
        }

        foreach (self::READ_AUDITED as $model) {
            $model::retrieved(fn ($instance) => app(ReadAuditAggregator::class)->remember($instance));
        }

        Event::listen(Login::class, fn (Login $e) => app(AuditLogger::class)->record(
            'auth.login', null, ['guard' => $e->guard], userId: $e->user->getAuthIdentifier(), entityType: 'auth',
        ));
        // A fresh login never inherits a previous second-factor verification (A-04).
        Event::listen(Login::class, function () {
            if (app()->bound('session.store') && request()->hasSession()) {
                request()->session()->forget(RequireStaffMfa::SESSION_KEY);
            }
        });
        Event::listen(Logout::class, function (Logout $e) {
            if ($e->user !== null) {
                app(AuditLogger::class)->record('auth.logout', null, ['guard' => $e->guard], userId: $e->user->getAuthIdentifier(), entityType: 'auth');
            }
        });
        Event::listen(Failed::class, fn (Failed $e) => app(AuditLogger::class)->record(
            'auth.login_failed',
            null,
            // Identifier is hashed: an email is personal data and must not sit in plain text in the trail.
            ['guard' => $e->guard, 'identifier_hash' => hash_hmac('sha256', strtolower((string) ($e->credentials['email'] ?? '')), (string) config('app.key'))],
            userId: $e->user?->getAuthIdentifier(),
            entityType: 'auth',
        ));
    }
}
