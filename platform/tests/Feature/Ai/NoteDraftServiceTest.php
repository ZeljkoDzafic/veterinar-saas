<?php

namespace Tests\Feature\Ai;

use App\Domain\Clinical\Ai\AiDisabledException;
use App\Domain\Clinical\Ai\AiGateway;
use App\Domain\Clinical\Ai\AiGatewayException;
use App\Domain\Clinical\Ai\AnthropicAiGateway;
use App\Domain\Clinical\Ai\NoteDraftService;
use App\Domain\Clinical\Ai\NullAiGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeAiGateway;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** ADR-0017: AI nacrt bilješke iza flaga, sa fake providerom (nikad pravi ključ ni mreža). */
class NoteDraftServiceTest extends TestCase
{
    use PortFixtures;

    private int $orgId;

    private string $uid;

    protected function setUp(): void
    {
        parent::setUp();
        $org = $this->makeOrg('Ambulanta AI');
        $this->orgId = $org->id;
        // E-04: ambulanta mora izričito uključiti funkciju (zadano isključeno).
        $org->forceFill(['settings' => ['ai' => ['note_draft' => true]]])->save();
        $this->uid = (string) $this->makeUser('ai-vet@example.test')->id;
        Http::preventStrayRequests();
    }

    private function service(FakeAiGateway $gateway, bool $enabled = true): NoteDraftService
    {
        config(['ai.note_draft.enabled' => $enabled]);
        $this->app->instance(AiGateway::class, $gateway);

        return $this->app->make(NoteDraftService::class);
    }

    /** @return list<array<string, mixed>> */
    private function auditRows(): array
    {
        return DB::table('audit_logs')->where('event_type', 'like', 'ai.note_draft.%')->orderBy('id')->get()
            ->map(fn ($r) => ['event' => $r->event_type, 'entity' => $r->entity_type, 'meta' => json_decode((string) $r->metadata, true)])->all();
    }

    #[Test]
    public function itIsOffByDefaultAndTheDefaultGatewayNeverTouchesTheNetwork(): void
    {
        $this->assertFalse((bool) config('ai.note_draft.enabled'));
        $this->assertInstanceOf(NullAiGateway::class, $this->app->make(AiGateway::class));

        $service = $this->app->make(NoteDraftService::class);
        $this->assertFalse($service->enabled());
        $this->expectException(AiDisabledException::class);
        try {
            $service->draft('Pas šepa.', '1', (string) $this->orgId);
        } finally {
            Http::assertNothingSent();
        }
    }

    #[Test]
    public function aFlagWithoutAKeyOrAKeyWithoutTheFlagStaysOff(): void
    {
        config(['ai.note_draft.enabled' => true, 'services.anthropic.key' => null]);
        $this->assertInstanceOf(NullAiGateway::class, $this->app->make(AiGateway::class));

        config(['ai.note_draft.enabled' => false, 'services.anthropic.key' => 'not-a-real-key']);
        $this->assertInstanceOf(NullAiGateway::class, $this->app->make(AiGateway::class));

        config(['ai.note_draft.enabled' => true, 'services.anthropic.key' => 'not-a-real-key']);
        $this->assertInstanceOf(AnthropicAiGateway::class, $this->app->make(AiGateway::class));
    }

    #[Test]
    public function theProviderOnlyReceivesRedactedTextAndAPromptThatForbidsInventingClinicalClaims(): void
    {
        $gateway = new FakeAiGateway('Pas Rex šepa, težina 12 kg, 12.03.2026.');
        $service = $this->service($gateway);

        $service->draft('Vlasnik Marko Marković (marko@example.test, +387 61 123 456, JMBG 0101990170001) kaže da Rex šepa. Težina 12 kg, 12.03.2026. Čip 977200000012345.', $this->uid, (string) $this->orgId, '77', ['Marko Marković']);

        foreach (['marko@example.test', '+387 61 123 456', '0101990170001', '977200000012345', 'Marko', 'Marković'] as $pii) {
            $this->assertStringNotContainsString($pii, $gateway->lastUser, "provider ne smije dobiti {$pii}");
        }
        $this->assertStringContainsString('12 kg', $gateway->lastUser);
        $this->assertStringContainsString('12.03.2026', $gateway->lastUser);
        $this->assertStringContainsString('Never add facts, never diagnose', $gateway->lastSystem);
        $this->assertStringContainsString('never introduce a number that is not in the input', $gateway->lastSystem);
        $this->assertSame(NoteDraftService::PROMPT_VERSION, 'vet-note-draft-v1');
    }

    #[Test]
    public function aDraftIsNeverWrittenToTheRecordAndOnlyTheConfirmedHumanTextIsReturned(): void
    {
        $before = DB::table('clinical_records')->count();
        $service = $this->service(new FakeAiGateway('Pas šepa na lijevu prednju nogu.'));

        $draft = $service->draft('pas šepa na lijevu prednju nogu', $this->uid, (string) $this->orgId, '77');
        $this->assertSame('draft', $draft->status());
        $this->assertSame($before, DB::table('clinical_records')->count());

        $final = $service->accept($draft, "  Pas šepa na lijevu prednju nogu, od jutros.  \n", $this->uid, (string) $this->orgId, '77');
        $this->assertSame('Pas šepa na lijevu prednju nogu, od jutros.', $final);
        $this->assertSame($before, DB::table('clinical_records')->count(), 'accept() ne upisuje u karton; to radi veterinar snimanjem forme');

        $this->expectException(InvalidArgumentException::class);
        $service->accept($draft, '   ', $this->uid, (string) $this->orgId);
    }

    #[Test]
    public function diagnosisTherapyAndInventedNumbersAreRejectedButTheVetsOwnWordsAreAllowed(): void
    {
        foreach ([
            'Vjerovatno infekcija, preporučujem antibiotik.',
            'Pas šepa. Dijagnoza: ruptura ligamenta.',
            'Pas šepa, temperatura 39.5.',
            'Dati 5 mg/kg dva puta dnevno.',
        ] as $bad) {
            $service = $this->service(new FakeAiGateway($bad));
            try {
                $service->draft('Pas šepa.', $this->uid, (string) $this->orgId);
                $this->fail("trebalo je odbiti: {$bad}");
            } catch (AiGatewayException $e) {
                $this->assertStringNotContainsString('antibiotik', $e->getMessage()); // poruka bez sadržaja
            }
        }

        $ok = $this->service(new FakeAiGateway('Dijagnoza (po veterinaru): ruptura. Temperatura 39.5.'));
        $draft = $ok->draft('Dijagnoza ruptura. Temperatura 39,5.', $this->uid, (string) $this->orgId);
        $this->assertStringContainsString('39.5', $draft->text);

        $rejected = array_values(array_filter($this->auditRows(), fn ($r) => $r['event'] === 'ai.note_draft.rejected'));
        $this->assertCount(4, $rejected);
        $this->assertSame('output_guard', $rejected[0]['meta']['reason_code']);
    }

    #[Test]
    public function theAuditTrailCarriesNoContentOnlyLengthsModelAndPromptVersion(): void
    {
        $service = $this->service(new FakeAiGateway('Pas šepa na lijevu nogu.'));
        $draft = $service->draft('Vlasnik zove 061123456. Pas šepa na lijevu nogu.', $this->uid, (string) $this->orgId, '77');
        $service->accept($draft, 'Pas šepa na lijevu nogu, ujutro.', $this->uid, (string) $this->orgId, '77');
        $service->discard($draft, $this->uid, (string) $this->orgId, '77');

        $rows = $this->auditRows();
        $this->assertSame(['ai.note_draft.generated', 'ai.note_draft.confirmed', 'ai.note_draft.discarded'], array_column($rows, 'event'));
        $this->assertSame('ai_note_draft', $rows[0]['entity']);
        $this->assertSame(['provider', 'model', 'prompt_version', 'input_chars', 'output_chars', 'redactions'], array_keys($rows[0]['meta']));
        $this->assertTrue($rows[1]['meta']['edited']);

        $dump = json_encode($rows, JSON_UNESCAPED_UNICODE);
        foreach (['šepa', '061123456', 'lijevu', 'Vlasnik'] as $content) {
            $this->assertStringNotContainsString($content, (string) $dump);
        }
    }

    #[Test]
    public function emptyOrTooLongInputIsRefusedBeforeAnythingIsSent(): void
    {
        $gateway = new FakeAiGateway;
        $service = $this->service($gateway);
        config(['ai.note_draft.max_input_chars' => 20]);

        foreach (['', '   ', str_repeat('a', 21)] as $input) {
            try {
                $service->draft($input, $this->uid, (string) $this->orgId);
                $this->fail('trebalo je odbiti ulaz');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, $gateway->calls);
    }

    #[Test]
    public function theAnthropicAdapterSendsOnlyTheCleanTextAndNeverPutsContentInErrors(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => 'Uredna bilješka.']]])
            ->push(['error' => 'tajni sadržaj odgovora'], 500)]);
        config(['ai.note_draft.enabled' => true, 'services.anthropic.key' => 'not-a-real-key']);
        $service = $this->app->make(NoteDraftService::class);

        $draft = $service->draft('Pas šepa. Zovite 061123456.', $this->uid, (string) $this->orgId);
        $this->assertSame('anthropic', $draft->provider);
        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return $request->hasHeader('x-api-key') && ! str_contains((string) $body, '061123456') && str_contains((string) $body, '[broj]');
        });

        try {
            $service->draft('Pas šepa.', $this->uid, (string) $this->orgId);
            $this->fail('očekivana greška provajdera');
        } catch (AiGatewayException $e) {
            $this->assertStringNotContainsString('tajni', $e->getMessage());
            $this->assertStringContainsString('500', $e->getMessage());
        }
    }
}
