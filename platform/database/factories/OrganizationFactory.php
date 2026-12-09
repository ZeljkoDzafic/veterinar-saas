<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        $name = fake()->company().' '.fake()->randomElement(['Veterinarska ordinacija', 'Veterinarska bolnica', 'Veterinarski centar']);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'country_code' => fake()->randomElement(['BA', 'RS', 'HR', 'ME', 'MK', 'SI']),
            'postal_code' => fake()->postcode(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
            'website' => fake()->url(),
            'license_number' => 'LIC-'.fake()->unique()->numberBetween(10000, 99999),
            'vat_number' => fake()->numerify('##########'),
            'fiscalization_jurisdiction' => fake()->randomElement(['fbi', 'rs', 'serbia', 'mk']),
            'status' => 'active',
            'settings' => [],
            'branding' => [],
            'trial_ends_at' => now()->addDays(30),
            'subscription_ends_at' => now()->addYear(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
        ]);
    }
}
