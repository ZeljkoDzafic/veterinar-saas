<?php

namespace App\Domain\Scheduling;

use App\Domain\Messaging\ChannelDispatcher;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Service;
use App\Models\Species;
use App\Models\Waitlist;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * D-03: waiting list. A person who found no free slot joins the list (unverified owner and animal
 * records, like an anonymous booking request, so nothing existing is exposed). When a slot is freed
 * (cancellation) the first matching entry is OFFERED it for a limited time; an expired, unanswered
 * offer passes the slot to the next entry if it is still free. The offer is only a message: the
 * slot is NOT reserved and booking still goes through the normal booking/confirmation flow.
 */
class WaitlistService
{
    public function __construct(private readonly ChannelDispatcher $dispatcher) {}

    /**
     * @param  array{first_name: string, last_name: string, phone: string, email?: ?string, sms?: bool}  $owner
     * @param  array{name: string, species_code: string}  $animal
     */
    public function join(Organization $org, Service $service, array $owner, array $animal, CarbonInterface $from, ?CarbonInterface $to, string $urgency = 'routine'): Waitlist
    {
        $max = (int) config('booking.waitlist.max_waiting_per_practice');
        if (Waitlist::query()->where('status', 'waiting')->count() >= $max) {
            throw new \DomainException('waitlist_full');
        }

        return DB::transaction(function () use ($org, $service, $owner, $animal, $from, $to, $urgency) {
            $ownerRow = Owner::create([
                'organization_id' => $org->id,
                'first_name' => $owner['first_name'],
                'last_name' => $owner['last_name'],
                'phone' => $owner['phone'],
                'email' => $owner['email'] ?? null,
                'is_active' => true,
                'marketing_opt_in' => false,
                'preferences' => ['source' => 'waitlist', 'unverified' => true, 'consent_channels' => ['sms' => ($owner['sms'] ?? false)]],
            ]);
            $animalRow = Animal::create([
                'organization_id' => $org->id,
                'owner_id' => $ownerRow->id,
                'species_id' => Species::where('code', $animal['species_code'])->value('id'),
                'name' => $animal['name'],
                'sex' => 'unknown',
                'status' => 'active',
            ]);

            return Waitlist::create([
                'organization_id' => $org->id,
                'animal_id' => $animalRow->id,
                'owner_id' => $ownerRow->id,
                'service_id' => $service->id,
                'preferred_date_from' => $from->toDateString(),
                'preferred_date_to' => $to?->toDateString(),
                'urgency' => $urgency,
                'status' => 'waiting',
            ]);
        });
    }

    /** A cancelled appointment frees its slot. */
    public function offerFreed(Appointment $freed): ?Waitlist
    {
        if ($freed->starts_at === null || $freed->starts_at->isPast()) {
            return null;
        }

        return $this->offerSlot($freed->service_id, $freed->starts_at, $freed->practitioner_id !== null ? $freed->practitioner_id : null);
    }

    public function offerSlot(int $serviceId, CarbonInterface $startsAt, ?int $practitionerId): ?Waitlist
    {
        $day = $startsAt->toDateString();
        $entry = Waitlist::query()->with(['owner', 'animal', 'organization'])
            ->where('status', 'waiting')->where('service_id', $serviceId)
            ->where('preferred_date_from', '<=', $day)
            ->where(fn ($q) => $q->whereNull('preferred_date_to')->orWhere('preferred_date_to', '>=', $day))
            ->when($practitionerId !== null, fn ($q) => $q->where(fn ($w) => $w->whereNull('preferred_practitioner_id')->orWhere('preferred_practitioner_id', $practitionerId)))
            ->orderByRaw("case urgency when 'urgent' then 0 when 'soon' then 1 else 2 end")
            ->orderBy('id')->first();

        if ($entry === null || ! $this->notify($entry, $startsAt)) {
            return null;
        }

        $entry->forceFill([
            'status' => 'notified',
            'notified_at' => now(),
            'expires_at' => now()->addHours((int) config('booking.waitlist.offer_hours')),
            'preferred_time_windows' => ['offered_starts_at' => $startsAt->toIso8601String(), 'practitioner_id' => $practitionerId],
        ])->save();

        return $entry;
    }

    /** Unanswered offers expire; a still-free slot goes to the next in line. @return int expired offers */
    public function expireOffers(): int
    {
        $expired = 0;
        $entries = Waitlist::query()->where('status', 'notified')->where('expires_at', '<', now())->get();
        foreach ($entries as $entry) {
            $entry->forceFill(['status' => 'expired'])->save();
            $expired++;

            $offer = (array) $entry->preferred_time_windows;
            $starts = isset($offer['offered_starts_at']) ? Carbon::parse($offer['offered_starts_at']) : null;
            if ($starts === null || $starts->isPast()) {
                continue;
            }
            $service = Service::query()->find($entry->service_id);
            $free = $service !== null && Appointment::findConflicts(
                (string) $entry->organization_id, $starts, $starts->copy()->addMinutes($service->duration_minutes),
                $service->buffer_before_minutes, $service->buffer_after_minutes,
                isset($offer['practitioner_id']) ? (string) $offer['practitioner_id'] : null,
            )->isEmpty();
            if ($free) {
                $this->offerSlot($entry->service_id, $starts, $offer['practitioner_id'] ?? null);
            }
        }

        return $expired;
    }

    /** C-14: the offer goes over the shared channel cascade (consent, practice switch, reachability, fall-through). */
    private function notify(Waitlist $entry, CarbonInterface $startsAt): bool
    {
        $owner = $entry->owner;
        if (! $owner instanceof Owner) {
            return false;
        }
        $params = [
            'animal' => (string) $entry->animal?->name,
            'practice' => (string) $entry->organization?->name,
            'when' => $startsAt->copy()->setTimezone((string) config('app.display_timezone'))->format('d.m.Y. H:i'),
            'hours' => (int) config('booking.waitlist.offer_hours'),
        ];

        return $this->dispatcher->deliver(
            [$owner],
            Purpose::Waitlist,
            function (Owner $o) use ($params): OutboundMessage {
                $locale = $o->preferred_language ?: (string) config('app.locale');

                return new OutboundMessage(
                    Purpose::Waitlist,
                    (string) __('reminders.waitlist_body', $params, $locale),
                    (string) __('reminders.waitlist_subject', $params, $locale),
                    $locale,
                    [$params['animal'], $params['practice'], $params['when'], (string) $params['hours']],
                );
            },
        )->delivered();
    }
}
