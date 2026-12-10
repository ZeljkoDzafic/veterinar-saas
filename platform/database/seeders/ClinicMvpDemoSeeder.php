<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Models\Species;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class ClinicMvpDemoSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::withoutGlobalScopes()->where('slug', 'demo-veterinaria-sarajevo')->firstOrFail();
        $vet = User::where('email', 'vet@demo.ba')->firstOrFail();
        $service = Service::withoutGlobalScopes()->where('organization_id', $org->id)->orderBy('name')->first();
        $species = Species::where('code', 'CANINE')->first() ?? Species::first();
        $vaccine = Vaccine::first();

        app('tenant')->setTenant($org);

        $owner = Owner::updateOrCreate(
            ['organization_id' => $org->id, 'email' => 'marko.m@example.com'],
            [
                'first_name' => 'Marko',
                'last_name' => 'Marković',
                'phone' => '+38761111222',
                'address' => 'Zmaja od Bosne 12',
                'city' => 'Sarajevo',
                'country_code' => 'BA',
                'preferred_language' => 'bs',
                'is_active' => true,
            ]
        );

        $animal = Animal::updateOrCreate(
            ['organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Rex'],
            [
                'species_id' => $species?->id,
                'sex' => 'male',
                'date_of_birth' => '2022-05-01',
                'status' => 'active',
                'microchip' => '985112345678901',
                'color' => 'Smeđa',
                'weight_kg' => 24.5,
                'weight_date' => now()->toDateString(),
            ]
        );

        $appointment = Appointment::updateOrCreate(
            [
                'organization_id' => $org->id,
                'animal_id' => $animal->id,
                'starts_at' => now()->startOfHour()->addDay(),
            ],
            [
                'owner_id' => $owner->id,
                'service_id' => $service?->id,
                'status' => 'confirmed',
                'booking_mode' => 'indirect',
                'ends_at' => now()->startOfHour()->addDay()->addMinutes(30),
                'duration_minutes' => 30,
                'reason' => 'Godišnji pregled i vakcinacija',
                'created_by' => $vet->id,
            ]
        );

        $encounter = Encounter::updateOrCreate(
            [
                'organization_id' => $org->id,
                'animal_id' => $animal->id,
                'appointment_id' => $appointment->id,
            ],
            [
                'owner_id' => $owner->id,
                'type' => 'consultation',
                'status' => 'in_progress',
                'started_at' => now()->subMinutes(20),
                'chief_complaint' => 'Redovna kontrola / vakcinacija',
                'history' => 'Bez ranijih ozbiljnih tegoba. Apetitet dobar.',
            ]
        );

        ClinicalRecord::updateOrCreate(
            [
                'organization_id' => $org->id,
                'encounter_id' => $encounter->id,
                'record_type' => 'soap',
                'version' => 1,
            ],
            [
                'animal_id' => $animal->id,
                'author_id' => $vet->id,
                'status' => 'draft',
                'subjective' => 'Vlasnik navodi da je pas energičan, bez povraćanja i proliva.',
                'objective' => 'T 38.4C, puls 92/min, disanje uredno, sluzokože ružičaste. Auskultacija bez patoloških šumova.',
                'assessment' => 'Klinički zdrav pas; indikovana revakcinacija.',
                'plan' => 'Aplicirati vakcinu, kontrola po potrebi / za 12 mjeseci revakcinacija.',
            ]
        );

        if ($vaccine) {
            Vaccination::updateOrCreate(
                [
                    'organization_id' => $org->id,
                    'animal_id' => $animal->id,
                    'vaccine_id' => $vaccine->id,
                    'administered_at' => now()->subMinutes(10),
                ],
                [
                    'owner_id' => $owner->id,
                    'encounter_id' => $encounter->id,
                    'administered_by' => $vet->id,
                    'route' => $vaccine->route ?? 'SC',
                    'dose_given' => 1,
                    'dose_unit' => 'ml',
                    'next_due_at' => now()->addYear()->toDateString(),
                    'is_booster' => false,
                    'notes' => 'Demo vakcinacija za MVP tok.',
                ]
            );
        }
    }
}
