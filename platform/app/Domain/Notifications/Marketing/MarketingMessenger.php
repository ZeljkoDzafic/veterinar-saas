<?php

namespace App\Domain\Notifications\Marketing;

use App\Mail\MarketingMail;
use App\Models\Animal;
use App\Models\MarketingConsent;
use App\Models\Notification;
use App\Models\Organization;
use App\Models\Owner;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Jedino mjesto kroz koje ide marketinška poruka vlasniku. Kanal je e-pošta (jedini kanal koji
 * u vet-saasu zaista šalje; SMS/WhatsApp/Viber dolaze kroz kaskadu iz sigurnosne/komunikacione
 * grane). Bez AKTIVNOG pristanka za datu namjenu `send()` ne šalje ništa, ni kad ga pozove ručni
 * kod. Zapis u `notifications` služi za dedup i dokaz slanja; nosi samo ID-eve, bez teksta.
 */
class MarketingMessenger
{
    public function __construct(private readonly MarketingConsentService $consents) {}

    public function send(Owner $owner, Animal $animal, string $purpose, string $template): bool
    {
        if ($owner->anonymized_at !== null || $owner->email === null || $owner->email === '') {
            return false;
        }

        $consent = $this->consents->active($owner, $purpose);

        if (! $consent instanceof MarketingConsent) {
            return false;
        }

        $practice = (string) Organization::withoutGlobalScopes()->whereKey($owner->organization_id)->value('name');
        $locale = in_array($owner->preferred_language, ['bs', 'sr', 'hr', 'sr-Cyrl', 'en'], true) ? $owner->preferred_language : 'bs';
        $unsubscribe = $this->unsubscribeUrl($consent);

        $params = ['animal' => $animal->name, 'practice' => $practice, 'unsubscribe' => $unsubscribe];
        $log = Notification::query()->withoutGlobalScope(TenantScope::class)->create([
            'organization_id' => $owner->organization_id,
            'type' => 'marketing.'.$template,
            'notifiable_id' => $owner->id,
            'notifiable_type' => Owner::class,
            'data' => ['animal_id' => $animal->id, 'purpose' => $purpose],
            'channel' => 'mail',
            'status' => 'pending',
            'priority' => 9,
        ]);

        try {
            Mail::to($owner->email)->send(new MarketingMail(
                __('marketing.subject_'.$template, $params, $locale),
                __('marketing.body_'.$template, $params, $locale),
                $unsubscribe,
            ));
            $log->forceFill(['status' => 'sent', 'sent_at' => now()])->save();

            return true;
        } catch (Throwable $e) {
            // Samo klasa greške: poruka izuzetka može sadržavati adresu primaoca.
            $log->forceFill(['status' => 'failed', 'error_message' => $e::class, 'retry_count' => 1])->save();

            return false;
        }
    }

    /** Nije istekao: odjava mora raditi i iz stare poruke. Posljedicu ima tek POST. */
    public function unsubscribeUrl(MarketingConsent $consent): string
    {
        return URL::signedRoute('marketing.unsubscribe.show', ['organization' => $consent->organization_id, 'consent' => $consent->id]);
    }

    /** Je li ova poruka (ljubimac + predložak) već poslana u zadnjih $days dana. */
    public function recentlySent(Owner $owner, Animal $animal, string $template, int $days): bool
    {
        return Notification::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $owner->organization_id)
            ->where('notifiable_type', Owner::class)
            ->where('notifiable_id', $owner->id)
            ->where('type', 'marketing.'.$template)
            ->where('status', 'sent')
            ->whereRaw("(data->>'animal_id')::bigint = ?", [$animal->id])
            ->where('sent_at', '>=', now()->subDays($days))
            ->exists();
    }
}
