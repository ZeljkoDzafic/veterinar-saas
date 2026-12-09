<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        // Demo organization
        $org = Organization::updateOrCreate(
            ['slug' => 'demo-veterinaria-sarajevo'],
            [
                'name' => 'Veterinaria "Svjetlost" Sarajevo',
                'slug' => 'demo-veterinaria-sarajevo',
                'description' => 'Moderna veterinarska ordinacija u srcu Sarajeva. Nudimo sve usluge za vaše ljubimce.',
                'address' => 'Zmaja od Bosne 15',
                'city' => 'Sarajevo',
                'country_code' => 'BA',
                'postal_code' => '71000',
                'latitude' => 43.8563,
                'longitude' => 18.4131,
                'phone' => '+38733123456',
                'email' => 'info@veterinaria-svjetlost.ba',
                'website' => 'https://veterinaria-svjetlost.ba',
                'license_number' => 'LIC-2024-001',
                'vat_number' => '1234567890001',
                'fiscalization_jurisdiction' => 'fbi',
                'status' => 'active',
                'settings' => [
                    'timezone' => 'Europe/Sarajevo',
                    'currency' => 'BAM',
                    'language' => 'bs',
                    'appointment_reminder_hours' => [24, 2],
                    'vaccination_reminder_days' => [7, 3, 1],
                ],
                'branding' => [
                    'primary_color' => '#22c55e',
                    'logo_url' => '/images/logo-demo.svg',
                ],
                'trial_ends_at' => now()->addDays(30),
                'subscription_ends_at' => now()->addYear(),
            ]
        );

        // Assign users to organization
        $users = User::whereIn('email', [
            'vet@demo.ba',
            'reception@demo.ba',
            'manager@demo.ba',
            'owner@demo.ba',
        ])->get();

        $roles = [
            'vet@demo.ba' => 'vet',
            'reception@demo.ba' => 'reception',
            'manager@demo.ba' => 'manager',
            'owner@demo.ba' => 'owner',
        ];

        foreach ($users as $user) {
            $roleKey = $roles[$user->email] ?? 'vet';
            $role = Role::where('key', $roleKey)->first();

            $org->users()->syncWithoutDetaching([
                $user->id => [
                    'roles' => json_encode([$roleKey]),
                    'permissions' => json_encode($role?->permissions ?? []),
                    'is_default' => true,
                    'joined_at' => now(),
                ],
            ]);

            $user->roles()->syncWithoutDetaching([
                $role->id => ['organization_id' => $org->id],
            ]);
        }

        // Second demo organization
        Organization::updateOrCreate(
            ['slug' => 'demo-veterinaria-belgrade'],
            [
                'name' => 'Veterinarska bolnica "Zdravlje" Beograd',
                'slug' => 'demo-veterinaria-belgrade',
                'description' => 'Veterinarska bolnica sa 24/7 hitnom službom.',
                'address' => 'Bulevar kralja Aleksandra 200',
                'city' => 'Beograd',
                'country_code' => 'RS',
                'postal_code' => '11000',
                'latitude' => 44.8048,
                'longitude' => 20.4781,
                'phone' => '+38111123456',
                'email' => 'info@veterinaria-zdravlje.rs',
                'website' => 'https://veterinaria-zdravlje.rs',
                'license_number' => 'LIC-2024-002',
                'vat_number' => '123456789',
                'fiscalization_jurisdiction' => 'rs',
                'status' => 'active',
                'settings' => [
                    'timezone' => 'Europe/Belgrade',
                    'currency' => 'RSD',
                    'language' => 'sr',
                ],
                'trial_ends_at' => now()->addDays(30),
                'subscription_ends_at' => now()->addYear(),
            ]
        );
    }
}
