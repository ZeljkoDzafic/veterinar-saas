<?php

namespace Tests\Feature\Filament;

use App\Filament\Practice\Resources\Animals\AnimalResource;
use App\Filament\Practice\Resources\Animals\Pages\ListAnimals;
use App\Models\Animal;
use App\Models\Organization;
use Filament\Notifications\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** E-05 UI: pretraga po čipu u listi životinja javlja samo vlastitu ambulantu i nazive sestrinskih jedinica. */
class MicrochipSearchTest extends TestCase
{
    use TenderFixtures;

    #[Test]
    public function theSearchActionFindsOwnAnimalsAndNamesASisterUnitWithoutLeakingAnythingElse(): void
    {
        $hq = $this->makeHeadquarters('Centrala čip UI');
        $mine = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Moja jedinica');
        $sister = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Sestrinska jedinica');
        $outsider = $this->makeOrg('Izvan grupacije');
        foreach ([[$mine, 'Moj pas'], [$sister, 'Tuđi pas'], [$outsider, 'Pas izvan']] as [$org, $name]) {
            $animal = $this->makeAnimal($org, $this->makeOwner($org, strtolower(str_replace(' ', '', $name)).'@example.test'), $name);
            $animal->forceFill(['microchip' => '977200000012345'])->save();
        }
        $this->actAsMember($this->memberOf($mine, 'reception'), $mine);

        $animal = Animal::query()->where('name', 'Moj pas')->firstOrFail();
        $expectedBody = implode("\n", [
            __('registry.search.in_practice', ['name' => 'Moj pas', 'url' => AnimalResource::getUrl('view', ['record' => $animal])]),
            __('registry.search.in_group', ['unit' => 'Sestrinska jedinica', 'city' => '-']),
            __('registry.search.registry_unavailable'),
        ]);

        // exactly this body and nothing else: the other practice's animal and the outsider are not in it
        $component = Livewire::test(ListAnimals::class)
            ->callAction('chipSearch', ['microchip' => '977 200 000 012345'])
            ->assertNotified(Notification::make()->title(__('registry.search.title'))->body($expectedBody)->persistent());

        $component->callAction('chipSearch', ['microchip' => '123'])->assertNotified();
    }
}
