<?php

namespace Tests\Feature\Events;

use App\Domain\Inventory\WithdrawalService;
use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Models\Animal;
use App\Models\ClinicalRecord;
use App\Models\Encounter;
use App\Models\Farm;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\OutboxEvent;
use App\Models\Owner;
use App\Models\Practitioner;
use App\Models\Room;
use App\Models\Service;
use App\Models\Species;
use App\Models\User;
use App\Models\WithdrawalRuleCatalogue;
use App\Services\InventoryService;
use App\Services\SchedulingService;
use App\Support\Tenancy\TenantContext;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DomainEventsTest extends TestCase
{
    protected Organization $orgA;

    protected User $vet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->vet = User::forceCreate([
            'first_name' => 'Dr',
            'last_name' => 'Vet',
            'email' => 'vet-events@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]));

        $this->orgA = Organization::forceCreate([
            'name' => 'Ordinacija A',
            'slug' => 'events-a',
            'status' => 'active',
        ]);

        app(TenantContext::class)->setTenant($this->orgA);
    }

    protected function patient(): array
    {
        $species = Species::create([
            'code' => 'CANINE',
            'category' => 'companion',
            'name' => ['bs' => 'Pas'],
        ]);
        $owner = Owner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Ana',
            'last_name' => 'Anić',
            'is_active' => true,
        ]);
        $animal = Animal::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $owner->id,
            'species_id' => $species->id,
            'name' => 'Rex',
            'sex' => 'male',
            'status' => 'active',
        ]);

        return [$owner, $animal];
    }

    #[Test]
    public function confirmedBookingRecordsEventAndFailedBookingRecordsNothing(): void
    {
        [$owner, $animal] = $this->patient();

        $surgeon = Practitioner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Kirurg',
            'last_name' => 'A',
            'provider_role' => 'surgeon',
            'is_active' => true,
        ]);
        $anesthesiologist = Practitioner::forceCreate([
            'organization_id' => $this->orgA->id,
            'first_name' => 'Anesteziolog',
            'last_name' => 'A',
            'provider_role' => 'anesthesiologist',
            'is_active' => true,
        ]);
        $room = Room::forceCreate([
            'organization_id' => $this->orgA->id,
            'name' => 'Sala',
            'type' => 'surgery',
            'is_active' => true,
        ]);
        $service = Service::forceCreate([
            'organization_id' => $this->orgA->id,
            'code' => 'EV-SURG',
            'name' => 'Kirurgija',
            'type' => 'surgery',
            'booking_mode' => 'surgery',
            'duration_minutes' => 60,
            'buffer_before_minutes' => 5,
            'buffer_after_minutes' => 5,
            'required_practitioner_roles' => ['surgeon', 'anesthesiologist'],
            'required_resources' => [['resource_type' => 'room', 'role' => 'surgery']],
            'is_active' => true,
            'is_surgery' => true,
        ]);

        $scheduling = app(SchedulingService::class);
        $start = now()->addDays(3)->setTime(10, 0);
        $payload = [
            'animal_id' => $animal->id,
            'owner_id' => $owner->id,
            'practitioner_id' => $surgeon->id,
            'anesthesiologist_id' => $anesthesiologist->id,
            'room_id' => $room->id,
            'booking_mode' => 'direct',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(60),
            'created_by' => $this->vet->id,
        ];

        $scheduling->bookAppointment((string) $this->orgA->id, $service, $payload);

        $this->assertSame(1, OutboxEvent::where('event_type', 'appointment.confirmed')->count());

        try {
            $scheduling->bookAppointment((string) $this->orgA->id, $service, $payload);
            $this->fail('Očekivan konflikt.');
        } catch (BookingConflictException) {
            // Neuspjela transakcija ne smije ostaviti outbox zapis.
            $this->assertSame(1, OutboxEvent::where('event_type', 'appointment.confirmed')->count());
            $this->assertSame(0, OutboxEvent::where('event_type', 'appointment.requested')->count());
        }
    }

    #[Test]
    public function clinicalAndBillingEventsAreRecorded(): void
    {
        [$owner, $animal] = $this->patient();

        $encounter = Encounter::forceCreate([
            'organization_id' => $this->orgA->id,
            'animal_id' => $animal->id,
            'owner_id' => $owner->id,
            'type' => 'consultation',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $record = ClinicalRecord::forceCreate([
            'organization_id' => $this->orgA->id,
            'encounter_id' => $encounter->id,
            'animal_id' => $animal->id,
            'author_id' => $this->vet->id,
            'record_type' => 'soap',
            'status' => 'draft',
            'subjective' => 'S',
            'objective' => 'O',
            'assessment' => 'A',
            'plan' => 'P',
            'version' => 1,
        ]);

        $record->sign($this->vet);
        $record->correct(['assessment' => 'A2'], 'Ispravka', $this->vet);

        $this->assertSame(1, OutboxEvent::where('event_type', 'clinical.signed')->count());
        $this->assertSame(1, OutboxEvent::where('event_type', 'clinical.amended')->count());

        $invoice = Invoice::forceCreate([
            'organization_id' => $this->orgA->id,
            'owner_id' => $owner->id,
            'animal_id' => $animal->id,
            'invoice_number' => 'INV-EV-1',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'line_items' => [],
            'total' => 100,
            'status' => 'draft',
        ]);
        $invoice->issue($this->vet);

        $this->assertSame(1, OutboxEvent::where('event_type', 'billing.issued')->count());
    }

    #[Test]
    public function stockAndWithdrawalEventsAreRecordedOnce(): void
    {
        $inventory = app(InventoryService::class);
        $item = InventoryItem::forceCreate([
            'organization_id' => $this->orgA->id,
            'code' => 'EV-MED',
            'name' => 'Lijek',
            'type' => 'medication',
            'default_unit' => 'pcs',
            'is_active' => true,
        ]);

        $inventory->receiveStock((string) $this->orgA->id, (string) $item->id, 10, 'EV-BATCH', null, 1.0);
        $inventory->dispenseStock((string) $this->orgA->id, (string) $item->id, 2, null, null, null, 'Razlog', 'ev-key-1');
        // Retry istog utroška ne smije napraviti drugi event.
        $inventory->dispenseStock((string) $this->orgA->id, (string) $item->id, 2, null, null, null, 'Razlog', 'ev-key-1');

        $this->assertSame(1, OutboxEvent::where('event_type', 'stock.received')->count());
        $this->assertSame(1, OutboxEvent::where('event_type', 'stock.dispensed')->count());

        $farm = Farm::forceCreate([
            'organization_id' => $this->orgA->id,
            'name' => 'Farma',
            'is_active' => true,
        ]);
        WithdrawalRuleCatalogue::create([
            'version' => 'EV-1',
            'status' => 'active',
            'rules' => ['lijek' => ['meat_days' => 7, 'milk_days' => 2]],
        ]);

        app(WithdrawalService::class)->confirmWithdrawal(
            (string) $this->orgA->id,
            $farm,
            ['product_key' => 'lijek', 'rule_version' => 'EV-1', 'administered_at' => now()->toDateTimeString()],
            $this->vet
        );

        $this->assertSame(1, OutboxEvent::where('event_type', 'withdrawal.confirmed')->count());
    }
}
