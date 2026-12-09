<?php

namespace Database\Seeders;

use App\Models\Species;
use Illuminate\Database\Seeder;

class SpeciesSeeder extends Seeder
{
    public function run(): void
    {
        $species = [
            [
                'code' => 'CANINE',
                'category' => 'companion',
                'name' => [
                    'bs' => 'Pas',
                    'sr' => 'Пас',
                    'sr-Cyrl' => 'Пас',
                    'hr' => 'Pas',
                    'sl' => 'Pes',
                    'mk' => 'Куче',
                    'en' => 'Dog',
                ],
                'vital_ranges' => [
                    'temperature_min' => 37.5,
                    'temperature_max' => 39.2,
                    'heart_rate_min' => 60,
                    'heart_rate_max' => 140,
                    'respiratory_rate_min' => 10,
                    'respiratory_rate_max' => 30,
                    'spo2_min' => 95,
                ],
                'vaccination_protocols' => [
                    'core' => [
                        ['name' => 'DHPPi', 'doses' => [6, 9, 12, 16, 52], 'unit' => 'weeks', 'interval_weeks' => 3],
                        ['name' => 'Rabies', 'doses' => [12], 'unit' => 'weeks', 'boosters' => [52, 104, 156]],
                    ],
                    'non_core' => [
                        ['name' => 'Leptospirosis', 'doses' => [12, 16], 'unit' => 'weeks', 'boosters' => [52]],
                        ['name' => 'Bordetella', 'doses' => [8], 'unit' => 'weeks', 'boosters' => [52]],
                        ['name' => 'Lyme', 'doses' => [12, 16], 'unit' => 'weeks', 'boosters' => [52]],
                    ],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'FELINE',
                'category' => 'companion',
                'name' => [
                    'bs' => 'Mačka',
                    'sr' => 'Мачка',
                    'sr-Cyrl' => 'Мачка',
                    'hr' => 'Mačka',
                    'sl' => 'Mačka',
                    'mk' => 'Мачка',
                    'en' => 'Cat',
                ],
                'vital_ranges' => [
                    'temperature_min' => 38.0,
                    'temperature_max' => 39.5,
                    'heart_rate_min' => 120,
                    'heart_rate_max' => 240,
                    'respiratory_rate_min' => 15,
                    'respiratory_rate_max' => 30,
                    'spo2_min' => 95,
                ],
                'vaccination_protocols' => [
                    'core' => [
                        ['name' => 'FVRCP', 'doses' => [6, 9, 12, 16], 'unit' => 'weeks', 'interval_weeks' => 3],
                        ['name' => 'Rabies', 'doses' => [12], 'unit' => 'weeks', 'boosters' => [52, 104, 156]],
                    ],
                    'non_core' => [
                        ['name' => 'FeLV', 'doses' => [8, 12], 'unit' => 'weeks', 'boosters' => [52]],
                        ['name' => 'FIV', 'doses' => [8, 12], 'unit' => 'weeks', 'boosters' => [52]],
                    ],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'EQUINE',
                'category' => 'equine',
                'name' => [
                    'bs' => 'Konj',
                    'sr' => 'Коњ',
                    'sr-Cyrl' => 'Коњ',
                    'hr' => 'Konj',
                    'sl' => 'Konj',
                    'mk' => 'Конј',
                    'en' => 'Horse',
                ],
                'vital_ranges' => [
                    'temperature_min' => 37.2,
                    'temperature_max' => 38.3,
                    'heart_rate_min' => 28,
                    'heart_rate_max' => 44,
                    'respiratory_rate_min' => 8,
                    'respiratory_rate_max' => 16,
                    'spo2_min' => 95,
                ],
                'vaccination_protocols' => [
                    'core' => [
                        ['name' => 'Tetanus', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                        ['name' => 'EEE/WEE', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                        ['name' => 'West Nile', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                        ['name' => 'Rabies', 'doses' => [26], 'unit' => 'weeks', 'boosters' => [52]],
                    ],
                    'risk_based' => [
                        ['name' => 'Influenza', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [26]],
                        ['name' => 'Strangles', 'doses' => [26, 28], 'unit' => 'weeks', 'boosters' => [52]],
                    ],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'BOVINE',
                'category' => 'livestock',
                'name' => [
                    'bs' => 'Govedo',
                    'sr' => 'Говедо',
                    'sr-Cyrl' => 'Говедо',
                    'hr' => 'Govedo',
                    'sl' => 'Govedo',
                    'mk' => 'Говедо',
                    'en' => 'Cattle',
                ],
                'vital_ranges' => [
                    'temperature_min' => 38.0,
                    'temperature_max' => 39.5,
                    'heart_rate_min' => 60,
                    'heart_rate_max' => 80,
                    'respiratory_rate_min' => 10,
                    'respiratory_rate_max' => 30,
                    'spo2_min' => 95,
                ],
                'is_active' => true,
            ],
            [
                'code' => 'OVINE',
                'category' => 'livestock',
                'name' => [
                    'bs' => 'Ovca',
                    'sr' => 'Овца',
                    'sr-Cyrl' => 'Овца',
                    'hr' => 'Ovca',
                    'sl' => 'Ovca',
                    'mk' => 'Овца',
                    'en' => 'Sheep',
                ],
                'vital_ranges' => [
                    'temperature_min' => 38.5,
                    'temperature_max' => 40.0,
                    'heart_rate_min' => 70,
                    'heart_rate_max' => 90,
                    'respiratory_rate_min' => 12,
                    'respiratory_rate_max' => 20,
                    'spo2_min' => 95,
                ],
                'is_active' => true,
            ],
            [
                'code' => 'PORCINE',
                'category' => 'livestock',
                'name' => [
                    'bs' => 'Svinja',
                    'sr' => 'Свиња',
                    'sr-Cyrl' => 'Свиња',
                    'hr' => 'Svinja',
                    'sl' => 'Svinja',
                    'mk' => 'Свиња',
                    'en' => 'Pig',
                ],
                'vital_ranges' => [
                    'temperature_min' => 38.5,
                    'temperature_max' => 40.0,
                    'heart_rate_min' => 70,
                    'heart_rate_max' => 90,
                    'respiratory_rate_min' => 10,
                    'respiratory_rate_max' => 20,
                    'spo2_min' => 95,
                ],
                'is_active' => true,
            ],
            [
                'code' => 'AVIAN',
                'category' => 'livestock',
                'name' => [
                    'bs' => 'Ptica',
                    'sr' => 'Птица',
                    'sr-Cyrl' => 'Птица',
                    'hr' => 'Ptica',
                    'sl' => 'Ptica',
                    'mk' => 'Птица',
                    'en' => 'Bird',
                ],
                'vital_ranges' => [
                    'temperature_min' => 40.0,
                    'temperature_max' => 42.0,
                    'heart_rate_min' => 250,
                    'heart_rate_max' => 350,
                    'respiratory_rate_min' => 20,
                    'respiratory_rate_max' => 40,
                    'spo2_min' => 95,
                ],
                'is_active' => true,
            ],
            [
                'code' => 'EXOTIC',
                'category' => 'exotic',
                'name' => [
                    'bs' => 'Egzotične životinje',
                    'sr' => 'Егзотичне животиње',
                    'sr-Cyrl' => 'Егзотичне животиње',
                    'hr' => 'Egzotične životinje',
                    'sl' => 'Egzotične živali',
                    'mk' => 'Егзотични животни',
                    'en' => 'Exotic Animals',
                ],
                'is_active' => true,
            ],
            [
                'code' => 'WILDLIFE',
                'category' => 'wildlife',
                'name' => [
                    'bs' => 'Divlje životinje',
                    'sr' => 'Дивље животиње',
                    'sr-Cyrl' => 'Дивље животиње',
                    'hr' => 'Divlje životinje',
                    'sl' => 'Divje živali',
                    'mk' => 'Дивли животни',
                    'en' => 'Wildlife',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($species as $specie) {
            Species::updateOrCreate(
                ['code' => $specie['code']],
                $specie
            );
        }
    }
}
