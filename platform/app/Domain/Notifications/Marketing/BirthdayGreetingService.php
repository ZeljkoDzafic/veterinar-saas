<?php

namespace App\Domain\Notifications\Marketing;

use App\Models\Animal;
use App\Models\MarketingConsent;
use App\Models\Owner;
use App\Support\Tenancy\TenantScope;
use Carbon\CarbonImmutable;

/**
 * Rođendanska čestitka za ljubimca (port iz dental-saas PX-13). Radi u kontekstu JEDNE ambulante.
 *
 * Šalje se samo vlasniku s aktivnim pristankom `birthday_greeting` prema toj ambulanti, najviše
 * jednom godišnje po ljubimcu, i nikad ne nosi klinički sadržaj. Aktivan ljubimac je onaj bez
 * datuma smrti sa statusom `active`. Rođendan vlasnika: šema nema datum rođenja vlasnika, pa
 * se ne obrađuje (dodavanje bi tražilo novo polje i pravni osnov; vidi PORT-FROM-DENTAL).
 */
class BirthdayGreetingService
{
    public const TEMPLATE = 'birthday_greeting';

    public function __construct(private readonly MarketingMessenger $messenger) {}

    /** @return list<array{owner: Owner, animal: Animal}> */
    public function due(int $organizationId, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now((string) config('app.timezone', 'UTC'));
        $due = [];

        $consents = MarketingConsent::query()->withoutGlobalScope(TenantScope::class)
            ->active()
            ->where('organization_id', $organizationId)
            ->where('purpose', MarketingConsent::PURPOSE_BIRTHDAY)
            ->pluck('owner_id');

        $owners = Owner::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organizationId)
            ->whereIn('id', $consents)
            ->whereNull('anonymized_at')
            ->get();

        foreach ($owners as $owner) {
            $animals = Animal::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)
                ->where('owner_id', $owner->id)
                ->where('status', 'active')
                ->whereNull('date_of_death')
                ->whereNotNull('date_of_birth')
                ->get();

            foreach ($animals as $animal) {
                if ($animal->date_of_birth === null || ! $this->isBirthdayOn(CarbonImmutable::instance($animal->date_of_birth), $today)) {
                    continue;
                }

                if (! $this->messenger->recentlySent($owner, $animal, self::TEMPLATE, 300)) {
                    $due[] = ['owner' => $owner, 'animal' => $animal];
                }
            }
        }

        return $due;
    }

    public function send(Owner $owner, Animal $animal): bool
    {
        return $this->messenger->send($owner, $animal, MarketingConsent::PURPOSE_BIRTHDAY, self::TEMPLATE);
    }

    public function isBirthdayOn(CarbonImmutable $birthday, CarbonImmutable $day): bool
    {
        // 29. februar se u neprestupnoj godini slavi 28. februara.
        if ($birthday->month === 2 && $birthday->day === 29 && ! $day->isLeapYear()) {
            return $day->month === 2 && $day->day === 28;
        }

        return $birthday->month === $day->month && $birthday->day === $day->day;
    }
}
