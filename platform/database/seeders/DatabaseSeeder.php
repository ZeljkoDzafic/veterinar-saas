<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CountrySeeder::class,
            RoleSeeder::class,
            SpeciesSeeder::class,
            VaccineSeeder::class,
            UserSeeder::class,
            OrganizationSeeder::class,
            ServiceSeeder::class,
            ClinicMvpDemoSeeder::class,
        ]);
    }
}
