<?php

namespace Tests\Feature\Portal;

use App\Jobs\DeliverPortalOtp;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\DeterministicThrottle;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\OwnerPortalHttp;
use Tests\Support\PortFixtures;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * E-02: vlasnik vidi SAMO svoje depozite i pakete (API i web portal), samo čitanje, 404 dok funkcija nije uključena.
 * Svaki zahtjev ide kao neprivilegovana aplikativna rola pod vlasničkim RLS kontekstom.
 */
class DepositsPackagesPortalTest extends TestCase
{
    use DeterministicThrottle, OwnerPortalHttp, PortFixtures, UsesRlsRole;

    private const PHONE_A = '+38761111111';

    private Organization $org;

    private Organization $orgB;

    private Owner $ownerA;

    private Owner $ownerA2;

    private Owner $ownerB;

    /** @var array<string, int> */
    private array $deposit = [];

    /** @var array<string, int> */
    private array $package = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateThrottleAndClock();
        config(['deposits.enabled' => true]);

        $this->org = $this->makeOrg('Ambulanta Depoziti A');
        $this->orgB = $this->makeOrg('Ambulanta Depoziti B');
        $this->ownerA = $this->makeOwner($this->org, 'da@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($this->org, 'da2@example.test', 'Ante');
        $this->ownerB = $this->makeOwner($this->orgB, 'db@example.test', 'Bosa');
        $this->ownerA->update(['phone' => self::PHONE_A]);

        foreach (['a' => [$this->org, $this->ownerA, '31.00'], 'a2' => [$this->org, $this->ownerA2, '47.00'], 'b' => [$this->orgB, $this->ownerB, '59.00']] as $k => [$org, $owner, $amount]) {
            [$service, $appointment] = $this->asOwner(function () use ($org, $owner, $k) {
                $service = Service::forceCreate(['organization_id' => $org->id, 'name' => 'Usluga '.$k, 'type' => 'surgery', 'booking_mode' => 'direct', 'duration_minutes' => 30]);
                $animal = $this->makeAnimal($org, $owner, 'Zivotinja '.$k);
                $appointment = Appointment::forceCreate([
                    'organization_id' => $org->id, 'service_id' => $service->id, 'animal_id' => $animal->id, 'owner_id' => $owner->id, 'status' => 'confirmed', 'booking_mode' => 'direct',
                    'starts_at' => Carbon::parse('+4 days'), 'ends_at' => Carbon::parse('+4 days 30 minutes'), 'duration_minutes' => 30,
                ]);

                return [$service, $appointment];
            });
            $this->deposit[$k] = (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('appointment_deposits', [
                'organization_id' => $org->id, 'appointment_id' => $appointment->id, 'owner_id' => $owner->id, 'service_id' => $service->id, 'amount' => $amount,
                'currency' => 'BAM', 'status' => 'pending', 'due_at' => now()->addDay(), 'forfeit_on_no_show' => true,
            ]));
            $this->package[$k] = (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('owner_packages', [
                'organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Paket '.strtoupper($k), 'service_ids' => json_encode([$service->id]), 'sessions_total' => 5,
                'sessions_used' => 1, 'status' => 'active', 'purchased_at' => now(), 'currency' => 'BAM', 'refundable' => true, 'expires_at' => now()->addDays(20),
            ]));
        }

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function login(string $phone): void
    {
        $this->clearPortalThrottle($phone);
        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => $phone])->assertRedirect('/moj-portal/prijava/kod');
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $job) use (&$code) {
            $code = $job->code;

            return true;
        });
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect();
    }

    #[Test]
    public function theApiIsNotFoundWhileTheFlagIsOff(): void
    {
        config(['deposits.enabled' => false]);
        $h = $this->bearer($this->ownerA);
        $this->getJson('/api/portal/deposits', $h)->assertNotFound();
        $this->getJson('/api/portal/packages', $h)->assertNotFound();
    }

    #[Test]
    public function anOwnerSeesOnlyOwnDepositsAndPackagesNeverAnotherOwnerInTheSamePracticeOrAnotherPractice(): void
    {
        $h = $this->bearer($this->ownerA);

        $deposits = $this->getJson('/api/portal/deposits', $h)->assertOk();
        $this->assertCount(1, $deposits->json('data'));
        $this->assertSame($this->deposit['a'], $deposits->json('data.0.id'));
        $this->assertSame('31.00', $deposits->json('data.0.amount'));
        $this->assertSame('pending', $deposits->json('data.0.status'));
        $this->assertTrue($deposits->json('data.0.pay_at_reception'));
        $this->assertFalse($deposits->json('data.0.pay_online'), 'no provider is configured: fail-closed');
        foreach (['47.00', '59.00', 'Usluga a2', 'Usluga b'] as $foreign) {
            $this->assertStringNotContainsString($foreign, (string) $deposits->getContent());
        }

        $packages = $this->getJson('/api/portal/packages', $h)->assertOk();
        $this->assertCount(1, $packages->json('data'));
        $this->assertSame('Paket A', $packages->json('data.0.name'));
        $this->assertSame(4, $packages->json('data.0.sessions_left'));
        $this->assertStringNotContainsString('Paket B', (string) $packages->getContent());
        $this->assertStringNotContainsString('Paket A2', (string) $packages->getContent());
    }

    #[Test]
    public function theOwnerCannotWriteOrPayAnythingThroughTheApi(): void
    {
        $h = $this->bearer($this->ownerA);
        foreach ([['post', '/api/portal/deposits'], ['put', '/api/portal/deposits/'.$this->deposit['a']], ['delete', '/api/portal/deposits/'.$this->deposit['a']], ['post', '/api/portal/packages'], ['patch', '/api/portal/packages/'.$this->package['a']]] as [$verb, $uri]) {
            $this->assertContains($this->json($verb, $uri, ['status' => 'paid'], $h)->getStatusCode(), [404, 405], "{$verb} {$uri} must not exist");
        }

        // and the database refuses the write even for a hand-made statement under the owner role
        $this->asOwner(fn () => DB::statement('SELECT 1'));
        $this->setDbContext(null);
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA->id]);
        $this->assertSame(0, DB::update("UPDATE appointment_deposits SET status = 'paid' WHERE id = ?", [$this->deposit['a']]), 'no UPDATE policy for the owner role');
        $this->assertSame(0, DB::update('UPDATE owner_packages SET sessions_used = 0 WHERE id = ?', [$this->package['a']]));
    }

    #[Test]
    public function theWebPortalShowsTheOwnDepositsAndPackagesReadOnly(): void
    {
        $this->login(self::PHONE_A);

        $page = $this->get('/moj-portal/depoziti')->assertOk();
        $page->assertSee('31.00')->assertSee('Paket A')->assertSee('data-testid="deposit-'.$this->deposit['a'].'"', false);
        $page->assertDontSee('47.00')->assertDontSee('59.00')->assertDontSee('Paket B');
        $this->assertStringNotContainsString('<form', (string) $page->getContent(), 'read only: no forms on the page');

        $this->get('/moj-portal/vise')->assertOk()->assertSee(__('deposits.portal.nav'));
        config(['deposits.enabled' => false]);
        $this->get('/moj-portal/depoziti')->assertNotFound();
        $this->get('/moj-portal/vise')->assertOk()->assertDontSee(__('deposits.portal.nav'));
    }

    #[Test]
    public function aGuestIsRedirectedAndTheApiNeedsAToken(): void
    {
        $this->get('/moj-portal/depoziti')->assertRedirect();
        $this->getJson('/api/portal/deposits')->assertUnauthorized();
    }
}
