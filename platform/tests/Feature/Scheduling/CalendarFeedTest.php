<?php

namespace Tests\Feature\Scheduling;

use App\Domain\Scheduling\CalendarFeed;
use App\Models\Practitioner;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class CalendarFeedTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    #[Test]
    public function feedIsTokenGatedHashedRotatableAndFreeOfOwnerData(): void
    {
        $org = $this->makeOrg('Kal A');
        $other = $this->makeOrg('Kal B');
        $owner = $this->makeOwner($org, 'tajni@example.test', 'Tajni');
        $owner->forceFill(['phone' => '+38761999000'])->save();
        $animal = $this->makeAnimal($org, $owner, 'Reks');
        $practitioner = Practitioner::forceCreate(['organization_id' => $org->id, 'first_name' => 'Vet', 'last_name' => 'Jedan', 'provider_role' => 'vet', 'is_active' => true]);
        $mine = $this->makeAppointment($org, $owner, $animal, 'confirmed', now()->addDays(2));
        $theirOwner = $this->makeOwner($other, 'drugi@example.test', 'Drugi');
        $theirs = $this->makeAppointment($other, $theirOwner, $this->makeAnimal($other, $theirOwner, 'Strani'), 'confirmed', now()->addDays(2));
        DB::table('appointments')->where('id', $mine->id)->update(['practitioner_id' => $practitioner->id]);

        $token = app(CalendarFeed::class)->rotate($practitioner);
        $this->assertNotSame($token, DB::table('practitioners')->where('id', $practitioner->id)->value('calendar_feed_token_hash'));

        $this->actAsAppRole();
        $this->setDbContext(null);

        $res = $this->get('/api/calendar/'.$token.'.ics')->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $body = $res->getContent();
        $this->assertStringContainsString('appointment-'.$mine->id.'@mojveterinar', $body);
        $this->assertStringNotContainsString('appointment-'.$theirs->id.'@', $body);
        $this->assertStringContainsString('Reks', $body);
        $this->assertStringNotContainsString('Tajni', $body);
        $this->assertStringNotContainsString('+38761999000', $body);

        $this->get('/api/calendar/'.str_repeat('a', 48).'.ics')->assertNotFound();

        // Rotation revokes the old link.
        $this->asOwner(fn () => app(CalendarFeed::class)->rotate($practitioner));
        $this->get('/api/calendar/'.$token.'.ics')->assertNotFound();
    }
}
