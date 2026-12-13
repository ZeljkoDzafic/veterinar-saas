<?php

namespace Tests\Feature\Privacy;

use App\Domain\Privacy\OwnerAccountRequestService;
use App\Mail\OwnerRequestLinkMail;
use App\Models\OwnerAccountRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** PD-01 from the mobile app: same flow, same neutral answer for every address, link only by e-mail. */
class OwnerRequestApiTest extends TestCase
{
    use PortFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        foreach (['ana@example.test', 'nema@example.test'] as $email) {
            RateLimiter::clear('owner-request:'.OwnerAccountRequestService::emailHash($email));
        }
        RateLimiter::clear('x');
    }

    #[Test]
    public function theAnswerIsTheSameForAKnownAndAnUnknownAddressAndOnlyAKnownOneGetsALinkByMail(): void
    {
        $this->makeOwner($this->makeOrg('Brisanje app'), 'ana@example.test');

        $known = $this->postJson('/api/public/owner-requests', ['email' => 'ana@example.test', 'kind' => 'delete'])->assertStatus(202)->assertHeader('Cache-Control', 'no-store, private');
        $unknown = $this->postJson('/api/public/owner-requests', ['email' => 'nema@example.test', 'kind' => 'delete'])->assertStatus(202);

        $this->assertSame($known->getContent(), $unknown->getContent(), 'no enumeration');
        Mail::assertQueued(OwnerRequestLinkMail::class, 1);
        Mail::assertQueued(OwnerRequestLinkMail::class, fn (OwnerRequestLinkMail $m) => $m->hasTo('ana@example.test') && str_contains($m->url, '/vlasnik/zahtjev/'));
        $this->assertSame(1, OwnerAccountRequest::query()->where('kind', 'delete')->where('status', 'pending')->count());
        $this->assertStringNotContainsString('ana@example.test', $known->getContent());
    }

    #[Test]
    public function aBadAddressOrKindIsRefusedAndNothingIsCreated(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->postJson('/api/public/owner-requests', ['email' => 'not-an-email', 'kind' => 'delete'])->assertStatus(422);
        $this->postJson('/api/public/owner-requests', ['email' => 'ana@example.test', 'kind' => 'wipe-everything'])->assertStatus(422);
        $this->postJson('/api/public/owner-requests', [])->assertStatus(422);
        Mail::assertNothingQueued();
        $this->assertSame(0, OwnerAccountRequest::query()->count());
    }
}
