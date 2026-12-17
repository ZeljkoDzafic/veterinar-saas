<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Farm;
use App\Models\FarmHerd;
use App\Models\HerdAnimal;
use App\Models\HerdHealthEvent;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Role;
use App\Models\Service;
use App\Models\Species;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Vaccine;
use App\Support\Tenancy\SystemContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Demo podaci za javni demo (mojveterinar.net): ordinacija, osoblje, vlasnik kucnog ljubimca i vlasnik
 * gazdinstva sa prijavom u web portal (/moj-portal). SVI PODACI SU IZMISLJENI.
 *
 * Za razliku od UserSeeder-a (fiksna lozinka `password123`, samo za razvoj) lozinke se generisu i ispisuju
 * JEDNOM; mogu se zadati sa DEMO_PASSWORD (min. 12 znakova). Idempotentan: ponovno pokretanje ne duplira
 * redove i resetuje lozinke. U produkciji radi samo uz DEMO_SEED_ALLOW=true i samo ako baza ne sadrzi
 * nijednu organizaciju koja nije demo (ne dira prave ambulante). Pokretanje:
 *   DEMO_SEED_ALLOW=true php artisan db:seed --class=PortalDemoSeeder --force
 */
class PortalDemoSeeder extends Seeder
{
    private const SLUG = 'demo-veterinaria-sarajevo';

    /** Demo organizacije koje stari razvojni seederi (OrganizationSeeder) prave; sve ostalo je prava ambulanta. */
    private const DEMO_SLUGS = ['demo-veterinaria-sarajevo', 'demo-veterinaria-belgrade'];

    /** Stari razvojni nalozi (UserSeeder, lozinka `password123`): na javnom demou se zakljucavaju nasumicnom lozinkom. */
    private const LEGACY_ACCOUNTS = ['admin@veterinar-saas.example', 'manager@demo.ba', 'owner@demo.ba'];

    /** @var array<string, string> email/telefon => lozinka (samo za ispis u konzoli) */
    public array $credentials = [];

    public function run(): void
    {
        if (app()->environment('production') && ! filter_var((string) getenv('DEMO_SEED_ALLOW'), FILTER_VALIDATE_BOOL)) {
            throw new RuntimeException('PortalDemoSeeder u produkciji trazi DEMO_SEED_ALLOW=true.');
        }

        $password = getenv('DEMO_PASSWORD') ?: Str::password(16, symbols: false);
        if (mb_strlen($password) < 12) {
            throw new RuntimeException('DEMO_PASSWORD mora imati najmanje 12 znakova.');
        }

        SystemContext::run(function () use ($password): void {
            $foreign = Organization::withoutGlobalScopes()->whereNotIn('slug', self::DEMO_SLUGS)->exists();
            if ($foreign) {
                throw new RuntimeException('Baza sadrzi organizacije koje nisu demo: odbijam seed.');
            }

            $this->call([CountrySeeder::class, RoleSeeder::class, SpeciesSeeder::class, VaccineSeeder::class]);

            $this->lockLegacyAccounts();
            $org = $this->organization();
            $vet = $this->staff($org, 'vet@demo.ba', 'Amir', 'Hodžić', 'vet', $password);
            $this->staff($org, 'reception@demo.ba', 'Lejla', 'Kovačević', 'reception', $password);
            $this->services($org);

            $this->petOwner($org, $vet, $password);
            $this->farmer($org, $vet, $password);
        });

        $this->command->info('Demo podaci uneseni (svi izmisljeni). Naloge i lozinku ispisujem samo ovdje:');
        foreach ($this->credentials as $login => $secret) {
            $this->command->line($login.'  '.$secret);
        }
    }

    private function lockLegacyAccounts(): void
    {
        foreach (self::LEGACY_ACCOUNTS as $email) {
            // Nasumicna lozinka koja se nigdje ne ispisuje: nalog je zakljucan, a vlasnik ga moze resetovati.
            User::query()->where('email', $email)->update(['password' => Hash::make(Str::password(32))]);
        }
    }

    private function organization(): Organization
    {
        return Organization::updateOrCreate(['slug' => self::SLUG], [
            'name' => 'Veterinarska ambulanta Svjetlost (demo)',
            'description' => 'Demo ambulanta sa izmišljenim podacima.',
            'address' => 'Zmaja od Bosne 15',
            'city' => 'Sarajevo',
            'country_code' => 'BA',
            'postal_code' => '71000',
            'phone' => '+38733123456',
            'email' => 'info@demo.mojveterinar.net',
            'status' => 'active',
            'settings' => ['timezone' => 'Europe/Sarajevo', 'currency' => 'BAM', 'language' => 'bs'],
            'trial_ends_at' => now()->addDays(30),
            'subscription_ends_at' => now()->addYear(),
        ]);
    }

    private function staff(Organization $org, string $email, string $first, string $last, string $roleKey, string $password): User
    {
        $user = User::updateOrCreate(['email' => $email], [
            'first_name' => $first, 'last_name' => $last, 'password' => Hash::make($password),
            'status' => 'active', 'email_verified_at' => now(),
        ]);
        $role = Role::where('key', $roleKey)->first();
        $org->users()->syncWithoutDetaching([$user->id => [
            'roles' => json_encode([$roleKey]), 'permissions' => json_encode($role->permissions ?? []),
            'is_default' => true, 'joined_at' => now(),
        ]]);
        $user->roles()->syncWithoutDetaching([$role->id => ['organization_id' => $org->id]]);
        $this->credentials[$email] = $password;

        return $user;
    }

    private function services(Organization $org): void
    {
        if (! Service::withoutGlobalScopes()->where('organization_id', $org->id)->exists()) {
            $this->call(ServiceSeeder::class);
        }
    }

    private function owner(Organization $org, string $first, string $last, string $email, string $phone, string $city, string $password): Owner
    {
        $owner = Owner::updateOrCreate(['organization_id' => $org->id, 'email' => $email], [
            'first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'city' => $city,
            'address' => 'Demo adresa 1', 'country_code' => 'BA', 'preferred_language' => 'bs', 'is_active' => true,
        ]);
        // Isti izraz kao PortalWeb\LoginController::credential(): lozinka je vezana za vlasnika, e-poštu i telefon.
        $secret = hash_hmac('sha256', serialize([$owner->id, $owner->organization_id, $owner->email, $owner->phone, $password]), (string) config('app.key'));
        DB::table('owners')->where('id', $owner->id)->update(['portal_password_hash' => Hash::make($secret)]);
        $this->credentials[$email.' / '.$phone] = $password;

        return $owner;
    }

    private function petOwner(Organization $org, User $vet, string $password): void
    {
        $owner = $this->owner($org, 'Marko', 'Marković', 'marko.m@example.com', '+38761111222', 'Sarajevo', $password);
        $dog = Species::where('code', 'CANINE')->first() ?? Species::first();
        $cat = Species::where('code', 'FELINE')->first() ?? $dog;
        $service = Service::withoutGlobalScopes()->where('organization_id', $org->id)->orderBy('name')->first();
        $vaccine = Vaccine::first();

        $rex = Animal::updateOrCreate(['organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Rex'], [
            'species_id' => $dog?->id, 'sex' => 'male', 'date_of_birth' => '2022-05-01', 'status' => 'active',
            'microchip' => '985112345678901', 'color' => 'Smeđa', 'weight_kg' => 24.5, 'weight_date' => now()->toDateString(),
        ]);
        Animal::updateOrCreate(['organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Mica'], [
            'species_id' => $cat?->id, 'sex' => 'female', 'date_of_birth' => '2023-03-12', 'status' => 'active',
            'color' => 'Siva', 'weight_kg' => 4.1, 'weight_date' => now()->toDateString(),
        ]);

        Appointment::updateOrCreate(
            ['organization_id' => $org->id, 'animal_id' => $rex->id, 'starts_at' => now()->startOfHour()->addDays(3)],
            ['owner_id' => $owner->id, 'service_id' => $service?->id, 'status' => 'confirmed', 'booking_mode' => 'indirect',
                'ends_at' => now()->startOfHour()->addDays(3)->addMinutes(30), 'duration_minutes' => 30,
                'reason' => 'Godišnji pregled i vakcinacija', 'created_by' => $vet->id],
        );

        if ($vaccine !== null) {
            Vaccination::updateOrCreate(
                ['organization_id' => $org->id, 'animal_id' => $rex->id, 'vaccine_id' => $vaccine->id, 'administered_at' => now()->subYear()->addDays(5)],
                ['owner_id' => $owner->id, 'administered_by' => $vet->id, 'route' => $vaccine->route ?? 'SC', 'dose_given' => 1,
                    'dose_unit' => 'ml', 'next_due_at' => now()->addDays(5)->toDateString()],
            );
        }
    }

    private function farmer(Organization $org, User $vet, string $password): void
    {
        $owner = $this->owner($org, 'Hasan', 'Delić', 'hasan.d@example.com', '+38762333444', 'Travnik', $password);
        $bovine = Species::where('code', 'BOVINE')->first() ?? Species::first();

        $farm = Farm::updateOrCreate(['organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Gazdinstvo Delić'], [
            'address' => 'Selo Brdo bb', 'city' => 'Travnik', 'is_active' => true,
        ]);
        $herd = FarmHerd::updateOrCreate(['organization_id' => $org->id, 'farm_id' => $farm->id, 'name' => 'Muzno stado'], [
            'species_id' => $bovine?->id, 'head_count' => 12, 'is_active' => true,
        ]);

        $animals = [];
        foreach ([['BA-100234', 'female', '2020-04-10'], ['BA-100235', 'female', '2021-02-02'], ['BA-100236', 'male', '2024-03-15']] as [$tag, $sex, $born]) {
            $animals[] = HerdAnimal::updateOrCreate(['organization_id' => $org->id, 'farm_id' => $farm->id, 'ear_tag' => $tag], [
                'farm_herd_id' => $herd->id, 'species_id' => $bovine?->id, 'sex' => $sex, 'birth_date' => $born,
                'location' => 'Štala 1', 'status' => 'active',
            ]);
        }

        $events = [
            ['vaccination', 'Vakcinacija protiv slinavke i šapa', now()->subMonths(5), now()->addDays(20)],
            ['deworming', 'Tretman protiv parazita', now()->subMonths(2), now()->addMonths(4)],
            ['inspection', 'Kontrola vimena i mlijeka', now()->subWeeks(2), null],
        ];
        foreach ($events as [$type, $title, $at, $next]) {
            HerdHealthEvent::updateOrCreate(['organization_id' => $org->id, 'farm_id' => $farm->id, 'title' => $title], [
                'farm_herd_id' => $herd->id, 'herd_animal_id' => null, 'event_type' => $type,
                'performed_at' => $at, 'next_due_at' => $next?->toDateString(), 'performed_by' => $vet->id,
                'performed_by_name' => $vet->getFullName(), 'owner_visible' => true,
            ]);
        }
    }
}
