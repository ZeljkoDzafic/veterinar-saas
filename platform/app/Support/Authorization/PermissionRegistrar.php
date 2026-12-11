<?php

namespace App\Support\Authorization;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PermissionRegistrar
{
    public static function register(): void
    {
        // Platform-level permissions
        Gate::define('platform.access', function (User $user) {
            return $user->hasRole('platform_admin');
        });

        Gate::define('platform.organizations.manage', function (User $user) {
            return $user->hasRole('platform_admin');
        });

        Gate::define('platform.users.manage', function (User $user) {
            return $user->hasRole('platform_admin');
        });

        Gate::define('platform.billing.manage', function (User $user) {
            return $user->hasRole('platform_admin');
        });

        // Organization-level permissions
        Gate::define('organization.view', function (User $user, $organization) {
            return $user->belongsToOrganization($organization);
        });

        Gate::define('organization.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization('org_admin', $organization);
        });

        Gate::define('organization.settings.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $organization);
        });

        Gate::define('organization.members.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $organization);
        });

        // Practitioner permissions
        Gate::define('practitioner.view', function (User $user, $practitioner) {
            return $user->belongsToOrganization($practitioner->organization);
        });

        Gate::define('practitioner.manage', function (User $user, $practitioner) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $practitioner->organization);
        });

        Gate::define('practitioner.schedule.manage', function (User $user, $practitioner) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $practitioner->organization)
                && ($user->id === $practitioner->user_id || $user->hasRoleInOrganization(['org_admin', 'manager'], $practitioner->organization));
        });

        // Room permissions
        Gate::define('room.view', function (User $user, $room) {
            return $user->belongsToOrganization($room->organization);
        });

        Gate::define('room.manage', function (User $user, $room) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $room->organization);
        });

        // Service permissions
        Gate::define('service.view', function (User $user, $service) {
            return $user->belongsToOrganization($service->organization);
        });

        Gate::define('service.manage', function (User $user, $service) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $service->organization);
        });

        Gate::define('service.pricing.manage', function (User $user, $service) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $service->organization);
        });

        // Client/Patient permissions
        Gate::define('owner.view', function (User $user, $owner) {
            return $user->belongsToOrganization($owner->organization);
        });

        Gate::define('owner.manage', function (User $user, $owner) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception', 'vet'], $owner->organization);
        });

        Gate::define('animal.view', function (User $user, $animal) {
            return $user->belongsToOrganization($animal->organization);
        });

        Gate::define('animal.manage', function (User $user, $animal) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception', 'vet'], $animal->organization);
        });

        // Clinical permissions
        Gate::define('encounter.view', function (User $user, $encounter) {
            return $user->belongsToOrganization($encounter->organization);
        });

        Gate::define('encounter.create', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet', 'vet_technician'], $organization);
        });

        Gate::define('encounter.manage', function (User $user, $encounter) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $encounter->organization);
        });

        Gate::define('encounter.export', function (User $user, $encounter) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet', 'vet_technician', 'specialist', 'surgeon'], $encounter->organization);
        });

        Gate::define('clinical_record.view', function (User $user, $record) {
            return $user->belongsToOrganization($record->organization);
        });

        Gate::define('clinical_record.create', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $organization);
        });

        Gate::define('clinical_record.sign', function (User $user, $record) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $record->organization)
                && $user->id === $record->author_id;
        });

        Gate::define('clinical_record.correct', function (User $user, $record) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $record->organization)
                && $user->id === $record->author_id;
        });

        // Medication permissions
        Gate::define('medication.view', function (User $user, $medication) {
            return $user->belongsToOrganization($medication->organization);
        });

        Gate::define('medication.prescribe', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $organization);
        });

        Gate::define('medication.administer', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet', 'vet_technician'], $organization);
        });

        Gate::define('medication.controlled.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $organization);
        });

        // Vaccination permissions
        Gate::define('vaccination.view', function (User $user, $vaccination) {
            return $user->belongsToOrganization($vaccination->organization);
        });

        Gate::define('vaccination.administer', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet', 'vet_technician'], $organization);
        });

        Gate::define('vaccination.certificate.issue', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $organization);
        });

        // Appointment permissions
        Gate::define('appointment.view', function (User $user, $appointment) {
            return $user->belongsToOrganization($appointment->organization);
        });

        Gate::define('appointment.book', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception', 'vet'], $organization);
        });

        Gate::define('appointment.manage', function (User $user, $appointment) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception'], $appointment->organization);
        });

        // Statusi otkazivanja: opravdano otkazivanje biljezi recepcija/uprava, otkazivanje od strane
        // veterinara moze i veterinar (npr. bolest, hitni slucaj).
        Gate::define('appointment.cancel_justified', function (User $user, $appointment) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception'], $appointment->organization);
        });

        Gate::define('appointment.cancel_by_vet', function (User $user, $appointment) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $appointment->organization);
        });

        Gate::define('appointment.check_in', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception', 'vet', 'vet_technician'], $organization);
        });

        // Emergency permissions
        Gate::define('emergency.view', function (User $user, $emergencyCase) {
            return $user->belongsToOrganization($emergencyCase->organization);
        });

        Gate::define('emergency.triage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $organization);
        });

        Gate::define('emergency.route', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $organization);
        });

        Gate::define('emergency.duty.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $organization);
        });

        // Inventory permissions
        Gate::define('inventory.view', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet', 'vet_technician', 'central_warehouse'], $organization);
        });

        Gate::define('inventory.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'central_warehouse'], $organization);
        });

        // Skladista i prenos zalihe izmedju skladista (006-tender-groups-warehouses)
        Gate::define('warehouse.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'central_warehouse'], $organization);
        });

        Gate::define('warehouse.transfer', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'central_warehouse'], $organization);
        });

        // Pregled grupacije: samo centrala (headquarters), samo agregati po jedinicama
        Gate::define('group.overview', function (User $user, $organization) {
            return $organization instanceof Organization
                && $organization->isHeadquarters()
                && $user->hasRoleInOrganization(['org_admin', 'group_admin'], $organization);
        });

        Gate::define('inventory.controlled.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'vet'], $organization);
        });

        // Billing permissions
        Gate::define('invoice.view', function (User $user, $invoice) {
            return $user->belongsToOrganization($invoice->organization);
        });

        Gate::define('invoice.create', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception'], $organization);
        });

        Gate::define('invoice.manage', function (User $user, $invoice) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $invoice->organization);
        });

        Gate::define('payment.process', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'reception'], $organization);
        });

        Gate::define('fiscalization.manage', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $organization);
        });

        // Consent permissions
        Gate::define('consent.view', function (User $user, $consent) {
            return $user->belongsToOrganization($consent->organization);
        });

        Gate::define('consent.grant', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet', 'reception'], $organization);
        });

        Gate::define('consent.revoke', function (User $user, $consent) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $consent->organization)
                || $user->id === $consent->granted_by;
        });

        Gate::define('data_sharing.request', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $organization);
        });

        Gate::define('data_sharing.approve', function (User $user, $request) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet'], $request->target_organization);
        });

        // Directory/Marketplace permissions
        Gate::define('directory.view', function (User $user, $listing) {
            return $listing->status === 'published' || $user->belongsToOrganization($listing->organization);
        });

        Gate::define('directory.manage', function (User $user, $listing) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $listing->organization);
        });

        Gate::define('marketplace.view', function (User $user, $item) {
            return $item->is_active || $user->belongsToOrganization($item->organization);
        });

        Gate::define('marketplace.manage', function (User $user, $item) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $item->organization);
        });

        // Document permissions
        Gate::define('document.view', function (User $user, $document) {
            if ($document->visibility === 'public') {
                return true;
            }
            if ($document->visibility === 'organization') {
                return $user->belongsToOrganization($document->organization);
            }
            if ($document->visibility === 'owner' && $document->owner_id) {
                return $user->id === $document->owner_id?->user_id;
            }

            return $user->belongsToOrganization($document->organization);
        });

        Gate::define('document.upload', function (User $user, $organization) {
            return $user->hasRoleInOrganization(['org_admin', 'manager', 'vet', 'vet_technician', 'reception'], $organization);
        });

        Gate::define('document.manage', function (User $user, $document) {
            return $user->hasRoleInOrganization(['org_admin', 'manager'], $document->organization);
        });
    }
}
