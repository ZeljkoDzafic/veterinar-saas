<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            [
                'code' => 'BA',
                'name_bs' => 'Bosna i Hercegovina',
                'name_sr' => 'Босна и Херцеговина',
                'name_sr_cyrl' => 'Босна и Херцеговина',
                'name_hr' => 'Bosna i Hercegovina',
                'name_sl' => 'Bosna in Hercegovina',
                'name_mk' => 'Босна и Херцеговина',
                'name_en' => 'Bosnia and Herzegovina',
                'currency_code' => 'BAM',
                'phone_prefix' => '+387',
                'emergency_number' => '124',
                'timezones' => ['Europe/Sarajevo'],
                'regions' => ['FBIH', 'RS', 'BD'],
                'is_eu' => false,
                'is_active' => true,
            ],
            [
                'code' => 'RS',
                'name_bs' => 'Srbija',
                'name_sr' => 'Србија',
                'name_sr_cyrl' => 'Србија',
                'name_hr' => 'Srbija',
                'name_sl' => 'Srbija',
                'name_mk' => 'Србија',
                'name_en' => 'Serbia',
                'currency_code' => 'RSD',
                'phone_prefix' => '+381',
                'emergency_number' => '1985',
                'timezones' => ['Europe/Belgrade'],
                'regions' => ['Vojvodina', 'Centralna Srbija'],
                'is_eu' => false,
                'is_active' => true,
            ],
            [
                'code' => 'HR',
                'name_bs' => 'Hrvatska',
                'name_sr' => 'Хрватска',
                'name_sr_cyrl' => 'Хрватска',
                'name_hr' => 'Hrvatska',
                'name_sl' => 'Hrvaška',
                'name_mk' => 'Хрватска',
                'name_en' => 'Croatia',
                'currency_code' => 'EUR',
                'phone_prefix' => '+385',
                'emergency_number' => '112',
                'timezones' => ['Europe/Zagreb'],
                'regions' => ['Zagrebačka', 'Splitsko-dalmatinska', 'Primorsko-goranska', 'Osječko-baranjska'],
                'is_eu' => true,
                'is_active' => true,
            ],
            [
                'code' => 'ME',
                'name_bs' => 'Crna Gora',
                'name_sr' => 'Црна Гора',
                'name_sr_cyrl' => 'Црна Гора',
                'name_hr' => 'Crna Gora',
                'name_sl' => 'Črna Gora',
                'name_mk' => 'Црна Гора',
                'name_en' => 'Montenegro',
                'currency_code' => 'EUR',
                'phone_prefix' => '+382',
                'emergency_number' => '112',
                'timezones' => ['Europe/Podgorica'],
                'regions' => ['Podgorička', 'Niksicka', 'Bar'],
                'is_eu' => false,
                'is_active' => true,
            ],
            [
                'code' => 'MK',
                'name_bs' => 'Severna Makedonija',
                'name_sr' => 'Северна Македонија',
                'name_sr_cyrl' => 'Северна Македонија',
                'name_hr' => 'Sjeverna Makedonija',
                'name_sl' => 'Severna Makedonija',
                'name_mk' => 'Северна Македонија',
                'name_en' => 'North Macedonia',
                'currency_code' => 'MKD',
                'phone_prefix' => '+389',
                'emergency_number' => '194',
                'timezones' => ['Europe/Skopje'],
                'regions' => ['Skopski', 'Bitolski', 'Tetovski'],
                'is_eu' => false,
                'is_active' => true,
            ],
            [
                'code' => 'SI',
                'name_bs' => 'Slovenija',
                'name_sr' => 'Словенија',
                'name_sr_cyrl' => 'Словенија',
                'name_hr' => 'Slovenija',
                'name_sl' => 'Slovenija',
                'name_mk' => 'Словенија',
                'name_en' => 'Slovenia',
                'currency_code' => 'EUR',
                'phone_prefix' => '+386',
                'emergency_number' => '112',
                'timezones' => ['Europe/Ljubljana'],
                'regions' => ['Ljubljana', 'Maribor', 'Celje'],
                'is_eu' => true,
                'is_active' => true,
            ],
        ];

        foreach ($countries as $country) {
            Country::updateOrCreate(
                ['code' => $country['code']],
                $country
            );
        }
    }
}
