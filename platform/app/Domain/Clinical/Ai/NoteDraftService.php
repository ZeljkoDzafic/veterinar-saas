<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

use App\Domain\Billing\Plans\EntitlementService;
use App\Models\Organization;
use App\Support\Audit\AuditLogger;
use App\Support\Privacy\PiiRedactor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * AI nacrt kliničke bilješke iz diktata/teksta (ADR-0017) — iza flaga `ai.note_draft.enabled`.
 *
 * GARANCIJE: (1) izlaz je samo NACRT (NoteDraft), ne klinički zapis; servis NEMA put upisa u
 * `clinical_records` ni u jednu drugu kliničku tabelu; (2) tekst ulazi u karton tek kad ga veterinar
 * pregleda, izmijeni i izričito potvrdi (`accept`), pa ga sam snimi kroz uobičajeni tok (nacrt zapisa,
 * pa potpis, Ustav §4); (3) bez dijagnoze, terapije, doza i izmišljenih brojeva (prompt + OutputGuard);
 * (4) identifikatori se uklanjaju prije slanja (PiiRedactor); (5) sadržaj se nikad ne loguje ni
 * audituje: audit nosi samo dužine, model i verziju prompta; (6) bez ključa/flaga je isključeno.
 */
final class NoteDraftService
{
    public const string PROMPT_VERSION = 'vet-note-draft-v1';

    private const string SYSTEM = <<<'TXT'
        You turn a veterinarian's dictated or typed text into a tidy clinical note DRAFT in the same language as the input.
        Rules: only restructure, correct spelling and punctuation, and group what the veterinarian already said (e.g. history, examination findings, procedures performed).
        Never add facts, never diagnose, never recommend or prescribe treatment, never name drugs or doses that were not said, never estimate prognosis, never infer anything that was not said.
        Copy every number, unit, drug name and date exactly as dictated; never introduce a number that is not in the input.
        If something is unclear or incomplete write "[nejasno]" instead of guessing. Do not include any names or contact details of people.
        Output only the note text, no preface and no commentary.
        TXT;

    public function __construct(
        private readonly AiGateway $gateway,
        private readonly PiiRedactor $redactor,
        private readonly OutputGuard $guard,
        private readonly AuditLogger $audit,
        private readonly AiUsageMeter $meter,
        private readonly EntitlementService $entitlements,
    ) {}

    /** Globalno: zastavica i provajder. Za konkretnu ambulantu vidi `enabledFor()`. */
    public function enabled(): bool
    {
        return (bool) config('ai.note_draft.enabled') && $this->gateway->enabled();
    }

    /**
     * Za ambulantu: globalno uključeno + entitlement `ai_note_draft` u planu + izričit izbor ambulante. Bez ambulante
     * (null) je uvijek isključeno: nacrt nema smisla ni mjeru potrošnje izvan ambulante.
     */
    public function enabledFor(int|string|null $organizationId): bool
    {
        if ($organizationId === null || ! $this->enabled() || ! $this->entitlements->can((int) $organizationId, 'ai_note_draft')) {
            return false;
        }

        return self::practiceOptedIn((int) $organizationId);
    }

    /** Izričit izbor ambulante (`settings.ai.note_draft`); zadano isključeno. Čita se pod RLS-om te ambulante (vlastiti red). */
    public static function practiceOptedIn(int $organizationId): bool
    {
        $settings = DB::table('organizations')->where('id', $organizationId)->value('settings');
        $decoded = is_string($settings) ? json_decode($settings, true) : (is_array($settings) ? $settings : []);

        return is_array($decoded) && (($decoded['ai']['note_draft'] ?? false) === true);
    }

    /** Uključuje/isključuje AI nacrt za ambulantu (org_admin); audit bez sadržaja. */
    public function setPracticeOptIn(Organization $organization, bool $enabled, int|string|null $userId = null): void
    {
        $settings = (array) ($organization->settings ?? []);
        $settings['ai'] = array_merge((array) ($settings['ai'] ?? []), ['note_draft' => $enabled]);
        $organization->forceFill(['settings' => $settings])->save();

        $this->audit->record('ai.note_draft.practice_switch', $organization, ['enabled' => $enabled], organizationId: $organization->getKey(), userId: $userId, entityType: 'organizations');
    }

    /**
     * @param  list<string>  $knownNames  imena koja se moraju ukloniti iz teksta (npr. vlasnik, ambulanta)
     *
     * @throws AiDisabledException
     * @throws AiGatewayException
     * @throws AiRateLimitedException
     * @throws InvalidArgumentException
     */
    public function draft(string $dictation, ?string $actorUserId, ?string $organizationId, ?string $animalId = null, array $knownNames = []): NoteDraft
    {
        if (! $this->enabledFor($organizationId)) {
            throw new AiDisabledException('AI nacrt bilješke nije uključen.');
        }

        $dictation = trim($dictation);
        $maxConfig = config('ai.note_draft.max_input_chars', 4000);
        $max = is_numeric($maxConfig) ? (int) $maxConfig : 4000;

        if ($dictation === '' || mb_strlen($dictation) > $max) {
            throw new InvalidArgumentException('Tekst za nacrt je prazan ili predug.');
        }

        try {
            $this->meter->assertAllowed((int) $organizationId, $actorUserId);
        } catch (AiRateLimitedException $e) {
            $this->record('ai.note_draft.rate_limited', $actorUserId, $organizationId, $animalId, ['reason' => $e->reason]);

            throw $e;
        }

        $clean = $this->redactor->redact($dictation, $knownNames);
        $tokens = config('ai.note_draft.max_output_tokens', 800);

        try {
            $completion = $this->gateway->complete(self::SYSTEM, $clean['text'], is_numeric($tokens) ? (int) $tokens : 800);
        } catch (AiGatewayException $e) {
            $this->meter->record((int) $organizationId, 'failed', mb_strlen($clean['text']), 0);
            $this->record('ai.note_draft.failed', $actorUserId, $organizationId, $animalId, ['reason' => 'gateway']);

            throw $e;
        }

        $violations = $this->guard->violations($clean['text'], $completion->text);

        if ($violations !== []) {
            $this->meter->record((int) $organizationId, 'rejected', mb_strlen($clean['text']), mb_strlen($completion->text), $completion->inputTokens, $completion->outputTokens);

            $this->record('ai.note_draft.rejected', $actorUserId, $organizationId, $animalId, [
                'reason_code' => 'output_guard', 'rejected_items' => count($violations), 'model' => $completion->model, 'prompt_version' => self::PROMPT_VERSION,
            ]);

            throw new AiGatewayException('Nacrt odbijen: sadrži dijagnostički, terapijski ili neizdiktiran sadržaj.');
        }

        $this->meter->record((int) $organizationId, 'generated', mb_strlen($clean['text']), mb_strlen($completion->text), $completion->inputTokens, $completion->outputTokens);
        $draft = new NoteDraft($completion->text, $completion->provider, $completion->model, self::PROMPT_VERSION, CarbonImmutable::now(), $clean['redactions']);

        $this->record('ai.note_draft.generated', $actorUserId, $organizationId, $animalId, [
            'provider' => $draft->provider,
            'model' => $draft->model,
            'prompt_version' => $draft->promptVersion,
            'input_chars' => mb_strlen($dictation),
            'output_chars' => mb_strlen($draft->text),
            'redactions' => $draft->redactions,
        ]);

        return $draft;
    }

    /**
     * Izričita potvrda veterinara: vraća tekst koji je ČOVJEK pregledao (ne sirovi izlaz modela) i
     * bilježi potvrdu. Ne upisuje ništa u karton; pozivalac (forma) umeće tekst u polje nacrta zapisa
     * koje veterinar tek zatim snima i potpisuje.
     *
     * @throws InvalidArgumentException
     */
    public function accept(NoteDraft $draft, string $finalText, ?string $actorUserId, ?string $organizationId, ?string $animalId = null): string
    {
        $finalText = trim($finalText);

        if ($finalText === '') {
            throw new InvalidArgumentException('Potvrđeni tekst je prazan.');
        }

        $this->record('ai.note_draft.confirmed', $actorUserId, $organizationId, $animalId, [
            'provider' => $draft->provider,
            'model' => $draft->model,
            'prompt_version' => $draft->promptVersion,
            'edited' => trim($draft->text) !== $finalText,
            'output_chars' => mb_strlen($finalText),
        ]);

        return $finalText;
    }

    /** Veterinar je odbacio nacrt (bez sadržaja u tragu). */
    public function discard(NoteDraft $draft, ?string $actorUserId, ?string $organizationId, ?string $animalId = null): void
    {
        $this->record('ai.note_draft.discarded', $actorUserId, $organizationId, $animalId, [
            'provider' => $draft->provider, 'model' => $draft->model, 'prompt_version' => $draft->promptVersion,
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function record(string $action, ?string $actorUserId, ?string $organizationId, ?string $animalId, array $context): void
    {
        $this->audit->record(
            $action,
            null,
            $context,
            organizationId: $organizationId,
            userId: $actorUserId,
            entityId: $animalId,
            entityType: 'ai_note_draft',
        );
    }
}
