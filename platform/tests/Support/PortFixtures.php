<?php

namespace Tests\Support;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Models\Species;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Sintetički podaci za testove prenesenih funkcija (nikad stvarni podaci vlasnika).
 */
trait PortFixtures
{
    protected function makeOrg(string $name = 'Ambulanta'): Organization
    {
        return Organization::forceCreate([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'status' => 'active',
        ]);
    }

    protected function makeOwner(Organization $org, string $email, string $first = 'Ana', ?int $userId = null): Owner
    {
        return Owner::forceCreate([
            'organization_id' => $org->id,
            'user_id' => $userId,
            'first_name' => $first,
            'last_name' => 'Test',
            'email' => $email,
            'phone' => '+38761000000',
            'address' => 'Ulica 1',
            'city' => 'Sarajevo',
            'tax_id' => '1234567890123',
            'preferences' => ['contact_method' => 'email'],
            'notes' => 'privatna napomena',
            'is_active' => true,
        ]);
    }

    protected function makeSpecies(): Species
    {
        return Species::query()->where('code', 'CANINE')->first()
            ?? Species::create(['code' => 'CANINE', 'category' => 'companion', 'name' => ['bs' => 'Pas']]);
    }

    protected function makeAnimal(Organization $org, Owner $owner, string $name = 'Reks', ?string $dob = null): Animal
    {
        return Animal::forceCreate([
            'organization_id' => $org->id,
            'owner_id' => $owner->id,
            'species_id' => $this->makeSpecies()->id,
            'name' => $name,
            'sex' => 'unknown',
            'status' => 'active',
            'date_of_birth' => $dob,
        ]);
    }

    protected function makeUser(string $email = 'portal@example.test'): User
    {
        return User::forceCreate([
            'first_name' => 'Portal',
            'last_name' => 'Korisnik',
            'email' => $email,
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
    }

    protected function makeAppointment(Organization $org, Owner $owner, Animal $animal, string $status, \DateTimeInterface $startsAt): Appointment
    {
        $service = Service::query()->withoutGlobalScopes()->where('organization_id', $org->id)->first()
            ?? Service::forceCreate(['organization_id' => $org->id, 'name' => 'Pregled', 'type' => 'consultation', 'booking_mode' => 'direct', 'duration_minutes' => 30]);

        return Appointment::forceCreate([
            'organization_id' => $org->id,
            'service_id' => $service->id,
            'animal_id' => $animal->id,
            'owner_id' => $owner->id,
            'status' => $status,
            'booking_mode' => 'direct',
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+30 minutes'),
            'duration_minutes' => 30,
        ]);
    }
}
