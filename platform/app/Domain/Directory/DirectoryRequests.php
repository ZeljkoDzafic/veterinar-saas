<?php

namespace App\Domain\Directory;

use App\Mail\DirectoryClaimCodeMail;
use App\Models\Country;
use App\Models\DirectoryClaimRequest;
use App\Models\DirectoryCorrectionRequest;
use App\Models\DirectoryProfile;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SystemContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Tok preuzimanja profila i zahtjeva za ispravku/uklanjanje. Javni koraci (podnošenje, provjera
 * koda, zahtjev za ispravku) pišu u zaštićene tabele kroz SystemContext; odobravanje radi platform
 * admin. Nijedna poruka ustanovi se ne šalje sama od sebe: jedini izlazni mail je kod koji se šalje
 * na javni kontakt kao odgovor na tuđi zahtjev za preuzimanje (transakcijski, ne marketinški).
 */
class DirectoryRequests
{
    public const CODE_TTL_MINUTES = 30;

    public const MAX_CODE_ATTEMPTS = 5;

    public function __construct(private readonly AuditLogger $audit) {}

    public function submitClaim(DirectoryProfile $profile, string $name, string $email, ?string $phone, ?string $message): DirectoryClaimRequest
    {
        abort_unless($profile->isClaimable(), 404);

        return SystemContext::run(function () use ($profile, $name, $email, $phone, $message) {
            $withCode = filled($profile->email);
            $code = $withCode ? (string) random_int(100000, 999999) : null;

            $claim = DirectoryClaimRequest::create([
                'directory_profile_id' => $profile->id,
                'status' => $withCode ? 'code_sent' : 'pending',
                'method' => $withCode ? 'code' : 'manual',
                'contact_name' => $name,
                'contact_email' => mb_strtolower($email),
                'contact_phone' => $phone,
                'message' => $message,
                'code_hash' => $code !== null ? Hash::make($code) : null,
                'code_expires_at' => $withCode ? now()->addMinutes(self::CODE_TTL_MINUTES) : null,
            ]);

            if ($code !== null) {
                Mail::to($profile->email)->send(new DirectoryClaimCodeMail($profile->name, $code, self::CODE_TTL_MINUTES));
            }

            $this->audit->record('directory.claim.requested', null, ['method' => $claim->method], null, null, $claim->id, 'directory_claim_requests');

            return $claim;
        });
    }

    /** @return 'ok'|'invalid'|'expired'|'locked' */
    public function verifyCode(DirectoryClaimRequest $claim, string $code): string
    {
        return SystemContext::run(function () use ($claim, $code) {
            $claim->refresh();
            if ($claim->status !== 'code_sent' || $claim->code_hash === null) {
                return 'invalid';
            }
            if ($claim->code_attempts >= self::MAX_CODE_ATTEMPTS) {
                return 'locked';
            }
            if ($claim->code_expires_at === null || $claim->code_expires_at->isPast()) {
                return 'expired';
            }
            if (! Hash::check($code, $claim->code_hash)) {
                $claim->update(['code_attempts' => $claim->code_attempts + 1]);

                return 'invalid';
            }
            $claim->update(['status' => 'verified', 'verified_at' => now(), 'code_hash' => null]);
            $this->audit->record('directory.claim.code_verified', null, [], null, null, $claim->id, 'directory_claim_requests');

            return 'ok';
        });
    }

    public function submitCorrection(DirectoryProfile $profile, string $kind, string $message, ?string $email): DirectoryCorrectionRequest
    {
        return SystemContext::run(function () use ($profile, $kind, $message, $email) {
            $request = DirectoryCorrectionRequest::create([
                'directory_profile_id' => $profile->id,
                'kind' => $kind,
                'message' => $message,
                'contact_email' => $email !== null && $email !== '' ? mb_strtolower($email) : null,
            ]);

            // Zahtjev za uklanjanje bez prepreka: profil se odmah skriva do pregleda administratora.
            if ($kind === 'removal') {
                $profile->update(['status' => 'hidden']);
            }
            $this->audit->record('directory.correction.requested', null, ['kind' => $kind], null, null, $request->id, 'directory_correction_requests');

            return $request;
        });
    }

    /**
     * Odobrenje: kreira organizaciju (na čekanju do uvođenja), nalog administratora (ako ne postoji)
     * i vezuje profil. Dozvoljeno za provjeren kod ili uz ručnu verifikaciju administratora.
     */
    public function approve(DirectoryClaimRequest $claim, ?User $admin, bool $manuallyVerified = false): Organization
    {
        if (! in_array($claim->status, ['verified', 'pending', 'code_sent'], true)) {
            throw new \DomainException('Zahtjev je već obrađen.');
        }
        if ($claim->status !== 'verified' && ! $manuallyVerified) {
            throw new \DomainException('Zahtjev nije verifikovan: potreban je ispravan kod ili ručna verifikacija.');
        }

        return DB::transaction(function () use ($claim, $admin) {
            $profile = $claim->profile;
            if (! $profile->isClaimable()) {
                throw new \DomainException('Profil nije dostupan za preuzimanje.');
            }

            $org = Organization::create([
                'name' => $profile->name,
                'slug' => $this->uniqueOrgSlug($profile->slug),
                'address' => $profile->address,
                'city' => $profile->city,
                'country_code' => Country::where('code', $profile->country_code)->exists() ? $profile->country_code : null,
                'phone' => $profile->phone,
                'email' => $profile->email ?: $claim->contact_email,
                'website' => $profile->website,
                'status' => 'pending',
            ]);

            $isNewUser = false;
            $user = User::where('email', $claim->contact_email)->first();
            if ($user === null) {
                [$first, $last] = array_pad(explode(' ', trim($claim->contact_name), 2), 2, '-');
                $user = User::create([
                    'email' => $claim->contact_email,
                    'password' => Str::random(48),
                    'first_name' => $first,
                    'last_name' => $last,
                    'status' => 'active',
                ]);
                $isNewUser = true;
            }
            $org->users()->syncWithoutDetaching([$user->id => [
                'roles' => json_encode(['org_admin']),
                'permissions' => json_encode(['organization.manage', 'organization.settings.manage', 'organization.members.manage']),
                'is_default' => $user->organizations()->count() === 0,
                'joined_at' => now(),
            ]]);

            $profile->update(['status' => 'claimed', 'claimed_organization_id' => $org->id, 'claimed_at' => now()]);
            $claim->update([
                'status' => 'approved', 'reviewed_by' => $admin?->id, 'reviewed_at' => now(),
                'created_organization_id' => $org->id, 'code_hash' => null,
            ]);
            // Ostali otvoreni zahtjevi za isti profil postaju nevažeći.
            DirectoryClaimRequest::where('directory_profile_id', $profile->id)->where('id', '!=', $claim->id)
                ->whereIn('status', ['pending', 'code_sent', 'verified'])
                ->update(['status' => 'rejected', 'reviewed_at' => now(), 'decision_note' => 'Profil je preuzet po drugom zahtjevu.']);

            $this->audit->record('directory.claim.approved', null, ['profile_id' => $profile->id], $org->id, $admin?->id, $claim->id, 'directory_claim_requests');

            if ($isNewUser) {
                // Korisnik sam postavlja lozinku preko standardnog linka za reset; lozinka se nikad ne šalje.
                try {
                    Password::sendResetLink(['email' => $user->email]);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            return $org;
        });
    }

    public function reject(DirectoryClaimRequest $claim, ?User $admin, ?string $note = null): void
    {
        if (in_array($claim->status, ['approved', 'rejected'], true)) {
            throw new \DomainException('Zahtjev je već obrađen.');
        }
        $claim->update(['status' => 'rejected', 'reviewed_by' => $admin?->id, 'reviewed_at' => now(), 'decision_note' => $note, 'code_hash' => null]);
        $this->audit->record('directory.claim.rejected', null, [], null, $admin?->id, $claim->id, 'directory_claim_requests');
    }

    /** Zahtjev za ispravku/uklanjanje je obrađen; za uklanjanje profil prelazi u removed, inače se vraća u active. */
    public function resolveCorrection(DirectoryCorrectionRequest $request, ?User $admin, bool $apply): void
    {
        $profile = $request->profile;
        if ($apply && $request->kind === 'removal') {
            $profile->update(['status' => 'removed']);
        } elseif (! $apply && $request->kind === 'removal' && $profile->status === 'hidden') {
            $profile->update(['status' => $profile->claimed_organization_id ? 'claimed' : 'active']);
        }
        $request->update(['status' => $apply ? 'applied' : 'dismissed', 'handled_by' => $admin?->id, 'handled_at' => now()]);
        $this->audit->record('directory.correction.'.($apply ? 'applied' : 'dismissed'), null, ['kind' => $request->kind], null, $admin?->id, $request->id, 'directory_correction_requests');
    }

    private function uniqueOrgSlug(string $base): string
    {
        $slug = $base;
        $i = 2;
        while (Organization::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
