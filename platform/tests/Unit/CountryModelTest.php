<?php

namespace Tests\Unit;

use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryModelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function itCanCreateACountry(): void
    {
        $country = Country::create([
            'code' => 'XY',
            'name_bs' => 'Test Country',
            'name_en' => 'Test Country',
            'currency_code' => 'TST',
            'phone_prefix' => '+999',
            'emergency_number' => '112',
            'is_eu' => false,
            'is_active' => true,
        ]);

        $this->assertEquals('XY', $country->code);
        $this->assertEquals('Test Country', $country->name_bs);
        $this->assertEquals('Test Country', $country->getLocalizedName('bs'));
        $this->assertEquals('Test Country', $country->getLocalizedName('en'));
    }
}
