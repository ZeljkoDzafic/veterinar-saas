<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'key' => 'platform_admin',
                'name' => 'Platform Administrator',
                'description' => 'Full platform access',
                'permissions' => ['*'],
                'is_system' => true,
            ],
            [
                'key' => 'org_admin',
                'name' => 'Organization Administrator',
                'description' => 'Full organization access',
                'permissions' => ['organization.manage', 'organization.settings.manage', 'organization.members.manage'],
                'is_system' => true,
            ],
            [
                'key' => 'vet',
                'name' => 'Veterinarian',
                'description' => 'Clinical access',
                'permissions' => ['clinical_record.create', 'clinical_record.sign', 'medication.prescribe', 'vaccination.administer', 'encounter.create'],
                'is_system' => true,
            ],
            [
                'key' => 'vet_technician',
                'name' => 'Veterinary Technician',
                'description' => 'Clinical support',
                'permissions' => ['encounter.create', 'medication.administer', 'vaccination.administer', 'vital_signs.create'],
                'is_system' => true,
            ],
            [
                'key' => 'surgeon',
                'name' => 'Surgeon',
                'description' => 'Surgical procedures',
                'permissions' => ['surgery.create', 'surgery.sign', 'anesthesia.create'],
                'is_system' => true,
            ],
            [
                'key' => 'anesthesiologist',
                'name' => 'Anesthesiologist',
                'description' => 'Anesthesia management',
                'permissions' => ['anesthesia.create', 'anesthesia.sign', 'medication.administer'],
                'is_system' => true,
            ],
            [
                'key' => 'specialist',
                'name' => 'Specialist',
                'description' => 'Specialized consultations',
                'permissions' => ['clinical_record.create', 'clinical_record.sign', 'encounter.create'],
                'is_system' => true,
            ],
            [
                'key' => 'reception',
                'name' => 'Reception',
                'description' => 'Booking and billing',
                'permissions' => ['appointment.book', 'appointment.manage', 'invoice.create', 'payment.process', 'owner.manage'],
                'is_system' => true,
            ],
            [
                'key' => 'manager',
                'name' => 'Practice Manager',
                'description' => 'Practice management',
                'permissions' => ['organization.settings.manage', 'organization.members.manage', 'inventory.manage', 'billing.manage'],
                'is_system' => true,
            ],
            [
                'key' => 'group_admin',
                'name' => 'Group Administrator',
                'description' => 'Group overview (headquarters), aggregated per unit; no clinical access to other units',
                'permissions' => ['group.overview', 'organization.settings.manage', 'organization.members.manage'],
                'is_system' => true,
            ],
            [
                'key' => 'central_warehouse',
                'name' => 'Central Warehouse',
                'description' => 'Stock only: warehouses, batches, expiry and stock transfers; no clinical records',
                'permissions' => ['inventory.view', 'inventory.manage', 'warehouse.manage', 'warehouse.transfer'],
                'is_system' => true,
            ],
            [
                'key' => 'owner',
                'name' => 'Pet Owner',
                'description' => 'Portal access',
                'permissions' => ['portal.access', 'consent.grant', 'consent.revoke'],
                'is_system' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['key' => $role['key']],
                $role
            );
        }
    }
}
