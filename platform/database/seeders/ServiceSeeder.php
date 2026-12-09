<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::where('slug', 'demo-veterinaria-sarajevo')->first();
        if (! $org) {
            return;
        }

        $services = [
            // Consultations
            [
                'code' => 'CONSULT',
                'name' => 'Opšti pregled',
                'description' => 'Osnovni klinički pregled sa anamnezom i fizičkim pregledom',
                'type' => 'consultation',
                'booking_mode' => 'direct',
                'duration_minutes' => 20,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'requires_consent' => false,
                'is_active' => true,
            ],
            [
                'code' => 'CONSULT_SPECIALIST',
                'name' => 'Specijalistički pregled',
                'description' => 'Pregled kod specijaliste (kardiologija, dermatologija, oftalmologija...)',
                'type' => 'consultation',
                'booking_mode' => 'indirect',
                'duration_minutes' => 30,
                'buffer_before_minutes' => 10,
                'buffer_after_minutes' => 10,
                'requires_consent' => false,
                'is_active' => true,
            ],
            // Vaccinations
            [
                'code' => 'VACC_DHPPi',
                'name' => 'Vakcinacija DHPPi',
                'description' => 'Zaščita od čestice, hepatitisa, parvovirusa i parainfluenze',
                'type' => 'vaccination',
                'booking_mode' => 'direct',
                'duration_minutes' => 15,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'allowed_species' => ['CANINE'],
                'requires_consent' => true,
                'is_active' => true,
            ],
            [
                'code' => 'VACC_RABIES',
                'name' => 'Vakcinacija protiv vesničke bolesti',
                'description' => 'Obavezna vakcinacija za sve pse i mačke',
                'type' => 'vaccination',
                'booking_mode' => 'direct',
                'duration_minutes' => 15,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'allowed_species' => ['CANINE', 'FELINE'],
                'requires_consent' => true,
                'is_active' => true,
            ],
            [
                'code' => 'VACC_FVRCP',
                'name' => 'Vakcinacija FVRCP',
                'description' => 'Zaščita od rinotraheitisa, kalicivirusa i panleukopenije',
                'type' => 'vaccination',
                'booking_mode' => 'direct',
                'duration_minutes' => 15,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'allowed_species' => ['FELINE'],
                'requires_consent' => true,
                'is_active' => true,
            ],
            // Surgery
            [
                'code' => 'SURG_CASTERATION',
                'name' => 'Kastriranje/sterilizacija',
                'description' => 'Kastriranje mušjaka ili sterilizacija ženki',
                'type' => 'surgery',
                'booking_mode' => 'surgery',
                'duration_minutes' => 60,
                'buffer_before_minutes' => 15,
                'buffer_after_minutes' => 30,
                'required_practitioner_roles' => ['surgeon', 'anesthesiologist'],
                'required_resources' => [
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'surgery'],
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'recovery'],
                ],
                'requires_consent' => true,
                'is_surgery' => true,
                'is_active' => true,
            ],
            [
                'code' => 'SURG_DENTAL',
                'name' => 'Stomatološka sanacija',
                'description' => 'Čišćenje zuba, ekstrakcije, dentalni RTG',
                'type' => 'surgery',
                'booking_mode' => 'surgery',
                'duration_minutes' => 90,
                'buffer_before_minutes' => 15,
                'buffer_after_minutes' => 30,
                'required_practitioner_roles' => ['surgeon', 'anesthesiologist'],
                'required_resources' => [
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'surgery'],
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'dental'],
                ],
                'requires_consent' => true,
                'is_surgery' => true,
                'is_active' => true,
            ],
            // Hospitalization
            [
                'code' => 'HOSP_DAY',
                'name' => 'Dnevna hospitalizacija',
                'description' => 'Hospitalizacija do 24h (infuzije, monitoring, liječenje)',
                'type' => 'hospitalization',
                'booking_mode' => 'hospitalization',
                'duration_minutes' => 480,
                'buffer_before_minutes' => 10,
                'buffer_after_minutes' => 10,
                'required_resources' => [
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'hospitalization'],
                ],
                'is_hospitalization' => true,
                'is_active' => true,
            ],
            // Emergency
            [
                'code' => 'EMERGENCY',
                'name' => 'Hitni pregled',
                'description' => 'Hitni slučaj - bez termina, odmah',
                'type' => 'emergency',
                'booking_mode' => 'emergency',
                'duration_minutes' => 30,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'requires_consent' => false,
                'is_emergency' => true,
                'is_active' => true,
            ],
            // Imaging
            [
                'code' => 'IMAG_XRAY',
                'name' => 'RTG snimanje',
                'description' => 'Rendgensko snimanje (toraks, abdomens, ekstremiteti)',
                'type' => 'imaging',
                'booking_mode' => 'indirect',
                'duration_minutes' => 15,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'required_resources' => [
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'imaging'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'IMAG_ULTRASOUND',
                'name' => 'Ultrazvuk',
                'description' => 'Abdomenski, kardijalni ili trončan ultrazvuk',
                'type' => 'imaging',
                'booking_mode' => 'indirect',
                'duration_minutes' => 20,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'required_resources' => [
                    ['resource_type' => 'room', 'resource_id' => null, 'role' => 'ultrasound'],
                ],
                'is_active' => true,
            ],
            // Lab
            [
                'code' => 'LAB_BLOOD',
                'name' => 'Krveni nalaz (hematologija + biohemija)',
                'description' => 'Kompletan krveni nalaz sa interpretacijom',
                'type' => 'lab',
                'booking_mode' => 'direct',
                'duration_minutes' => 15,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'is_active' => true,
            ],
            [
                'code' => 'LAB_URINE',
                'name' => 'Urinaliza sa sedimentom',
                'description' => 'Analiza urina sa mikroskopijom sedimenta',
                'type' => 'lab',
                'booking_mode' => 'direct',
                'duration_minutes' => 10,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'is_active' => true,
            ],
            // Telemedicine
            [
                'code' => 'TELEMED',
                'name' => 'Video konsultacija',
                'description' => 'Daljinski pregled preko video poziva',
                'type' => 'telemedicine',
                'booking_mode' => 'direct',
                'duration_minutes' => 15,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 5,
                'is_active' => true,
            ],
            // Euthanasia
            [
                'code' => 'EUTHANASIA',
                'name' => 'Humanitarna eutanazija',
                'description' => 'Smirivanje sa prethodnom sedacijom i potpisivanjem pristanka',
                'type' => 'euthanasia',
                'booking_mode' => 'indirect',
                'duration_minutes' => 30,
                'buffer_before_minutes' => 10,
                'buffer_after_minutes' => 10,
                'requires_consent' => true,
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['organization_id' => $org->id, 'code' => $service['code']],
                array_merge($service, ['organization_id' => $org->id])
            );
        }
    }
}
