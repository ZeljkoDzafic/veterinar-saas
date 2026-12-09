<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Platform admin
        $platformAdmin = User::updateOrCreate(
            ['email' => 'admin@veterinar-saas.example'],
            [
                'first_name' => 'Platform',
                'last_name' => 'Admin',
                'password' => Hash::make('password123'),
                'phone' => '+38761000000',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $platformAdmin->roles()->syncWithoutDetaching([
            Role::where('key', 'platform_admin')->first()->id => ['organization_id' => null],
        ]);

        // Demo users for organizations
        $users = [
            [
                'email' => 'vet@demo.ba',
                'first_name' => 'Amir',
                'last_name' => 'Hodžić',
                'phone' => '+38761123456',
            ],
            [
                'email' => 'reception@demo.ba',
                'first_name' => 'Lejla',
                'last_name' => 'Kovačević',
                'phone' => '+38761123457',
            ],
            [
                'email' => 'manager@demo.ba',
                'first_name' => 'Adnan',
                'last_name' => 'Petrović',
                'phone' => '+38761123458',
            ],
            [
                'email' => 'owner@demo.ba',
                'first_name' => 'Mirza',
                'last_name' => 'Hadžić',
                'phone' => '+38761123459',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => Hash::make('password123'),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ])
            );
        }
    }
}
