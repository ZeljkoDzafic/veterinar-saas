<?php

namespace App\Domain\Notifications\Marketing;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\MarketingConsent;
use App\Models\Owner;
use App\Models\VaccinationReminder;
use App\Support\Tenancy\TenantScope;
use Carbon\CarbonImmutable;

/**
 * Pozivi na kontrolu i revakcinaciju (port iz dental-saas RecallInviteService, PX-20/PX-32).
 * Radi u kontekstu JEDNE ambulante.
 *
 * Poziv je marketinška poruka: šalje se SAMO uz aktivan pristanak za namjenu `recall`
 * (`MarketingMessenger` provjerava drugi put, pa ni ručni poziv ne zaobilazi pristanak).
 * Poruka ne sadrži klinički sadržaj: ni vrstu vakcine ni dijagnozu.
 *
 * - kontrola: ljubimac čija je zadnja završena posjeta starija od N mjeseci i nema budući termin;
 * - revakcinacija: podsjetnik na vakcinaciju kasni najmanje LATE_DAYS dana i nije završen.
 *
 * Postojeća komanda `vaccination:reminders` (servisna poruka o roku vakcine, bez pristanka) se ne
 * mijenja; pravna kvalifikacija te poruke je NEPOTVRĐENA (vidi PORT-FROM-DENTAL, stavka 5).
 */
class RecallInviteService
{
    public const TEMPLATE_CHECKUP = 'recall_checkup';

    public const TEMPLATE_VACCINATION = 'recall_vaccination';

    public const LATE_DAYS = 14;

    private const FUTURE_STATUSES = ['requested', 'held', 'confirmed', 'checked_in', 'in_progress'];

    public function __construct(
        private readonly MarketingMessenger $messenger,
        private readonly MarketingConsentService $consents,
    ) {}

    /**
     * @return list<array{owner: Owner, animal: Animal, template: string, consented: bool}>
     */
    public function due(int $organizationId, int $months = 12, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $rows = [];
        $cutoff = $now->subMonths($months);

        $animals = Animal::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->whereNull('date_of_death')
            ->get();

        foreach ($animals as $animal) {
            $owner = $animal->owner()->withoutGlobalScope(TenantScope::class)->first();

            if (! $owner instanceof Owner || $owner->anonymized_at !== null || ! $owner->is_active) {
                continue;
            }

            $hasFuture = Appointment::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)->where('animal_id', $animal->id)
                ->whereIn('status', self::FUTURE_STATUSES)->where('starts_at', '>=', $now)->exists();

            if ($hasFuture) {
                continue;
            }

            $vaccinationLate = VaccinationReminder::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)->where('animal_id', $animal->id)
                ->whereIn('status', ['pending', 'sent', 'overdue'])
                ->where('due_date', '<=', $now->subDays(self::LATE_DAYS)->toDateString())->exists();

            if ($vaccinationLate) {
                $rows[] = $this->row($owner, $animal, self::TEMPLATE_VACCINATION);

                continue;
            }

            $lastVisit = Appointment::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)->where('animal_id', $animal->id)
                ->where('status', 'completed')->max('starts_at');

            if ($lastVisit !== null && CarbonImmutable::parse($lastVisit)->lessThan($cutoff)) {
                $rows[] = $this->row($owner, $animal, self::TEMPLATE_CHECKUP);
            }
        }

        return $rows;
    }

    public function invite(Owner $owner, Animal $animal, string $template, int $cooldownDays = 180): bool
    {
        // Nijedna marketinška poruka bez pristanka, bez izuzetka (ni ručno iz panela).
        if (! $this->consents->has($owner, MarketingConsent::PURPOSE_RECALL)) {
            return false;
        }

        if ($this->messenger->recentlySent($owner, $animal, $template, $cooldownDays)) {
            return false;
        }

        return $this->messenger->send($owner, $animal, MarketingConsent::PURPOSE_RECALL, $template);
    }

    /** @return array{owner: Owner, animal: Animal, template: string, consented: bool} */
    private function row(Owner $owner, Animal $animal, string $template): array
    {
        return ['owner' => $owner, 'animal' => $animal, 'template' => $template, 'consented' => $this->consents->has($owner, MarketingConsent::PURPOSE_RECALL)];
    }
}
