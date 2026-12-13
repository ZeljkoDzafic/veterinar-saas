<?php

namespace App\Domain\Privacy;

use App\Models\Appointment;
use App\Models\Consent;
use App\Models\DataSharingRequest;
use App\Models\MarketingConsent;
use App\Models\Owner;
use App\Models\OwnerChannelLink;
use App\Models\OwnerChannelLinkToken;
use App\Models\OwnerDevice;
use App\Models\User;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Anonimizacija identiteta vlasnika uz zadržavanje minimalnog zapisa.
 *
 * Šta se briše: ime, e-mail, telefon, adresa, poreski broj, koordinate, preferencije, napomene,
 * lokalizovana imena, veza sa korisničkim nalogom portala (nalog se anonimizira ako nije
 * osoblje), svi API tokeni; saglasnosti za dijeljenje i marketinški pristanci se opozivaju.
 *
 * Šta ostaje: red u `owners` (ID, ambulanta, datumi, oznaka `anonymized_at`) jer ga referenciraju
 * životinje, računi i klinički zapis ambulante. Klinički zapis životinje i računi se ne brišu
 * (obaveza čuvanja medicinske i fiskalne dokumentacije; rokovi po državi su NEPOTVRĐENI).
 *
 * Termin se nikad tiho ne otkazuje (AGENTS.md pravilo 9): ako vlasnik ima nadolazeći termin,
 * anonimizacija te ambulante se ne izvršava i zahtjev ostaje "blocked" dok termin ne prođe
 * ili ga ambulanta/vlasnik ne otkaže.
 */
class OwnerAnonymizer
{
    private const ACTIVE_APPOINTMENT_STATUSES = ['requested', 'held', 'confirmed', 'checked_in', 'in_progress', 'slot_exceeded'];

    public function __construct(
        private readonly OrganizationRunner $runner,
        private readonly PrivacyAudit $audit,
    ) {}

    /**
     * @return array{organizations: int, owners: int, blocked: int, consents_revoked: int, marketing_revoked: int, sharing_revoked: int, users_anonymized: int}
     */
    public function anonymizeByEmail(string $email): array
    {
        $summary = ['organizations' => 0, 'owners' => 0, 'blocked' => 0, 'consents_revoked' => 0, 'marketing_revoked' => 0, 'sharing_revoked' => 0, 'users_anonymized' => 0];

        foreach ($this->runner->organizationIds() as $organizationId) {
            $part = $this->runner->run($organizationId, fn () => $this->anonymizeInOrganization($organizationId, $email));

            if ($part === null) {
                continue;
            }

            $summary['organizations']++;
            foreach (['owners', 'blocked', 'consents_revoked', 'marketing_revoked', 'sharing_revoked'] as $key) {
                $summary[$key] += $part[$key];
            }

            foreach ($part['user_ids'] as $userId) {
                $summary['users_anonymized'] += $this->runner->run($organizationId, fn () => $this->anonymizeUser($userId), $userId) ? 1 : 0;
            }
        }

        return $summary;
    }

    /** @return list<Owner> */
    public function ownersByEmail(int $organizationId, string $email): array
    {
        return Owner::withTrashed()
            ->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organizationId)
            ->whereNull('anonymized_at')
            ->whereRaw('lower(email) = ?', [Str::lower($email)])
            ->get()
            ->all();
    }

    /**
     * @return array{owners: int, blocked: int, consents_revoked: int, marketing_revoked: int, sharing_revoked: int, user_ids: list<int>}|null
     */
    private function anonymizeInOrganization(int $organizationId, string $email): ?array
    {
        $owners = $this->ownersByEmail($organizationId, $email);

        if ($owners === []) {
            return null;
        }

        $part = ['owners' => 0, 'blocked' => 0, 'consents_revoked' => 0, 'marketing_revoked' => 0, 'sharing_revoked' => 0, 'user_ids' => []];

        foreach ($owners as $owner) {
            $upcoming = Appointment::withTrashed()
                ->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)
                ->where('owner_id', $owner->id)
                ->whereIn('status', self::ACTIVE_APPOINTMENT_STATUSES)
                ->where('starts_at', '>', now())
                ->exists();

            if ($upcoming) {
                $part['blocked']++;

                continue;
            }

            if ($owner->user_id !== null) {
                $part['user_ids'][] = (int) $owner->user_id;
            }

            $part['consents_revoked'] += Consent::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)->where('owner_id', $owner->id)->where('status', 'active')
                ->update(['status' => 'revoked', 'revoked_at' => now(), 'revocation_reason' => 'owner_account_deleted']);

            $part['marketing_revoked'] += MarketingConsent::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)->where('owner_id', $owner->id)->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoke_source' => 'account_deleted']);

            $part['sharing_revoked'] += DataSharingRequest::query()->withoutGlobalScope(TenantScope::class)
                ->where('organization_id', $organizationId)->where('owner_id', $owner->id)->whereIn('status', ['pending', 'approved'])
                ->update(['status' => 'revoked', 'access_revoked_at' => now()]);

            DB::table('owner_locales')->where('owner_id', $owner->id)->delete();

            // Portal tokens belong to the owner row: an anonymized owner must not stay logged in.
            $owner->tokens()->delete();
            OwnerDevice::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->delete();
            // Linked chats (spec 008): the chat id is personal data and must not outlive the account.
            OwnerChannelLink::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->delete();
            OwnerChannelLinkToken::query()->withoutGlobalScope(TenantScope::class)->where('owner_id', $owner->id)->delete();

            $owner->forceFill([
                'user_id' => null,
                'first_name' => 'Obrisan',
                'last_name' => 'vlasnik',
                'email' => null,
                'portal_password_hash' => null,
                'phone' => null,
                'address' => null,
                'city' => null,
                'postal_code' => null,
                'tax_id' => null,
                'preferences' => null,
                'marketing_opt_in' => false,
                'is_active' => false,
                'notes' => null,
                'anonymized_at' => now(),
            ])->save();

            $part['owners']++;
            $this->audit->record($organizationId, 'owner.anonymized', $owner, ['reason' => 'owner_account_request']);
        }

        return $part;
    }

    private function anonymizeUser(int $userId): bool
    {
        $user = User::query()->find($userId);

        if (! $user instanceof User) {
            return false;
        }

        // Nalog osoblja ili platform admina nosi tuđe obaveze: ne dira se, samo se odvaja od vlasnika.
        $isStaff = DB::table('user_organizations')->where('user_id', $userId)->exists()
            || (Schema::hasTable('user_roles') && DB::table('user_roles')->where('user_id', $userId)->exists());

        if ($isStaff) {
            return false;
        }

        // Tabelu tokena objavljuje Sanctum migracija koje u repou (još) nema; bez nje nema šta brisati.
        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', $user->getMorphClass())
                ->where('tokenable_id', $userId)
                ->delete();
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }

        $user->forceFill([
            'email' => 'deleted-'.$userId.'@deleted.invalid',
            'first_name' => 'Obrisan',
            'last_name' => 'nalog',
            'phone' => null,
            'avatar' => null,
            'preferences' => null,
            'password' => bcrypt(Str::random(64)),
            'remember_token' => null,
            'status' => 'inactive',
        ])->save();

        return true;
    }
}
