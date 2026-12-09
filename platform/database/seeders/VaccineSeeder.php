<?php

namespace Database\Seeders;

use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class VaccineSeeder extends Seeder
{
    public function run(): void
    {
        $vaccines = [
            // Canine core
            [
                'code' => 'DHPPi',
                'name' => 'DHPPi (Distemper, Hepatitis, Parvovirus, Parainfluenza)',
                'name_localized' => [
                    'bs' => 'DHPPi (Čestica, Hepatitis, Parvovirus, Parainfluenza)',
                    'sr' => 'DHPPi (Кишечница, Хепатитис, Парвовирус, Параинфлуенза)',
                    'en' => 'DHPPi (Distemper, Hepatitis, Parvovirus, Parainfluenza)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['CANINE'],
                'target_diseases' => ['Distemper', 'Hepatitis', 'Parvovirus', 'Parainfluenza'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'RABIES_CANINE',
                'name' => 'Rabies (Canine)',
                'name_localized' => [
                    'bs' => 'Vesnička bolest (psi)',
                    'sr' => 'Весничка болест (пси)',
                    'en' => 'Rabies (Dogs)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['CANINE'],
                'target_diseases' => ['Rabies'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'LEPTO',
                'name' => 'Leptospirosis',
                'name_localized' => [
                    'bs' => 'Leptospiroza',
                    'sr' => 'Лептоспироза',
                    'en' => 'Leptospirosis',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['CANINE'],
                'target_diseases' => ['Leptospirosis'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => false,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'BORDETELLA',
                'name' => 'Bordetella (Kennel Cough)',
                'name_localized' => [
                    'bs' => 'Bordetella (Kuckasti kašalj)',
                    'sr' => 'Бордетела (Куцасти кашљ)',
                    'en' => 'Bordetella (Kennel Cough)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['CANINE'],
                'target_diseases' => ['Bordetella bronchiseptica'],
                'route' => 'IN',
                'dose_volume' => '0.5 ml',
                'is_core' => false,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'LYME',
                'name' => 'Lyme Disease',
                'name_localized' => [
                    'bs' => 'Lyme bolest',
                    'sr' => 'Лајмова болест',
                    'en' => 'Lyme Disease',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['CANINE'],
                'target_diseases' => ['Borrelia burgdorferi'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => false,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            // Feline core
            [
                'code' => 'FVRCP',
                'name' => 'FVRCP (Feline Viral Rhinotracheitis, Calicivirus, Panleukopenia)',
                'name_localized' => [
                    'bs' => 'FVRCP (Rinotraheitis, Kalicivirus, Panleukopenija)',
                    'sr' => 'FVRCP (Вирусна ринотрахеитис, Калицивирус, Панлеукопенија)',
                    'en' => 'FVRCP (Feline Viral Rhinotracheitis, Calicivirus, Panleukopenia)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['FELINE'],
                'target_diseases' => ['FVR', 'Calicivirus', 'Panleukopenia'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'RABIES_FELINE',
                'name' => 'Rabies (Feline)',
                'name_localized' => [
                    'bs' => 'Vesnička bolest (mačke)',
                    'sr' => 'Весничка болест (мачке)',
                    'en' => 'Rabies (Cats)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['FELINE'],
                'target_diseases' => ['Rabies'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'FELV',
                'name' => 'Feline Leukemia Virus (FeLV)',
                'name_localized' => [
                    'bs' => 'FeLV (Mačja leukemija)',
                    'sr' => 'FeLV (Мачка leukемија)',
                    'en' => 'Feline Leukemia Virus',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['FELINE'],
                'target_diseases' => ['FeLV'],
                'route' => 'SC',
                'dose_volume' => '1 ml',
                'is_core' => false,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            // Equine
            [
                'code' => 'TETANUS_EQUINE',
                'name' => 'Tetanus (Equine)',
                'name_localized' => [
                    'bs' => 'Tetanus (konji)',
                    'sr' => 'Тетанус (коњи)',
                    'en' => 'Tetanus (Horses)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['EQUINE'],
                'target_diseases' => ['Tetanus'],
                'route' => 'IM',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'EEE_WEE',
                'name' => 'Eastern/Western Equine Encephalomyelitis',
                'name_localized' => [
                    'bs' => 'EEE/WEE (Encefalomijelitis konja)',
                    'sr' => 'EEE/WEE (Енцефаломијелитис коња)',
                    'en' => 'EEE/WEE',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['EQUINE'],
                'target_diseases' => ['EEE', 'WEE'],
                'route' => 'IM',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'WEST_NILE',
                'name' => 'West Nile Virus',
                'name_localized' => [
                    'bs' => 'West Nile virus',
                    'sr' => 'West Nile вирус',
                    'en' => 'West Nile Virus',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['EQUINE'],
                'target_diseases' => ['West Nile Virus'],
                'route' => 'IM',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'RABIES_EQUINE',
                'name' => 'Rabies (Equine)',
                'name_localized' => [
                    'bs' => 'Vesnička bolest (konji)',
                    'sr' => 'Весничка болест (коњи)',
                    'en' => 'Rabies (Horses)',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['EQUINE'],
                'target_diseases' => ['Rabies'],
                'route' => 'IM',
                'dose_volume' => '1 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            // Bovine
            [
                'code' => 'BVD',
                'name' => 'Bovine Viral Diarrhea (BVD)',
                'name_localized' => [
                    'bs' => 'BVD (Viruzna dijareja goveda)',
                    'sr' => 'BVD (Вирузна дијарея говеда)',
                    'en' => 'Bovine Viral Diarrhea',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['BOVINE'],
                'target_diseases' => ['BVD'],
                'route' => 'SC',
                'dose_volume' => '2 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
            [
                'code' => 'IBR',
                'name' => 'Infectious Bovine Rhinotracheitis (IBR)',
                'name_localized' => [
                    'bs' => 'IBR (Infekcijska rinotraheitis goveda)',
                    'sr' => 'IBR (Инфекцијска ринотрахеитис говеда)',
                    'en' => 'Infectious Bovine Rhinotracheitis',
                ],
                'manufacturer' => 'Various',
                'target_species' => ['BOVINE'],
                'target_diseases' => ['IBR'],
                'route' => 'SC',
                'dose_volume' => '2 ml',
                'is_core' => true,
                'requires_cold_chain' => true,
                'is_active' => true,
            ],
        ];

        foreach ($vaccines as $vaccine) {
            Vaccine::updateOrCreate(
                ['code' => $vaccine['code']],
                $vaccine
            );
        }
    }
}
