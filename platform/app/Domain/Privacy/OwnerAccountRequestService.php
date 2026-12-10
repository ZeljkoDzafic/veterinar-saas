<?php

namespace App\Domain\Privacy;

use App\Mail\OwnerRequestLinkMail;
use App\Models\OwnerAccountRequest;
use App\Support\Privacy\OrganizationRunner;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Tok zahtjeva za brisanje i izvoz naloga vlasnika.
 *
 * 1. `submit()`: javna stranica. Odgovor je ISTI za svaku adresu (postoji li vlasnik ili ne), a
 *    link se šalje samo ako postoji. Tihi limit po adresi; odgovor ostaje isti i kad je limit pao.
 * 2. Link je potpisan, vremenski ograničen i JEDNOKRATAN; GET samo prikazuje stranicu, a posljedicu
 *    ima tek POST (`confirm()`), da skeneri linkova u e-pošti ne izvrše zahtjev.
 * 3. Brisanje: potvrda zakazuje anonimizaciju za `privacy.deletion_grace_days`; do tada je
 *    moguće otkazivanje (`cancel()`). Izvoz se izvršava odmah pri POST-u.
 * 4. `processDue()` (komanda, dnevno) izvršava istekle grace periode i briše adrese iz zahtjeva.
 */
class OwnerAccountRequestService
{
    public function __construct(
        private readonly OrganizationRunner $runner,
        private readonly OwnerAnonymizer $anonymizer,
        private readonly OwnerExportService $exporter,
    ) {}

    public static function normalize(string $email): string
    {
        return Str::lower(trim($email));
    }

    public static function emailHash(string $email): string
    {
        return hash_hmac('sha256', self::normalize($email), (string) config('app.key'));
    }

    public function submit(string $email, string $kind): void
    {
        $email = self::normalize($email);
        $hash = self::emailHash($email);
        $limitKey = 'owner-request:'.$hash;

        if (RateLimiter::tooManyAttempts($limitKey, (int) config('privacy.requests_per_email_per_hour'))) {
            return;
        }
        RateLimiter::hit($limitKey, 3600);

        if (! in_array($kind, [OwnerAccountRequest::KIND_DELETE, OwnerAccountRequest::KIND_EXPORT], true) || ! $this->ownerExists($email)) {
            return;
        }

        $token = Str::random(48);
        OwnerAccountRequest::query()->create([
            'kind' => $kind,
            'email_hash' => $hash,
            'email_encrypted' => Crypt::encryptString($email),
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        Mail::to($email)->queue(new OwnerRequestLinkMail($kind, $this->confirmUrl($token)));
    }

    public function confirmUrl(string $token): string
    {
        return URL::temporarySignedRoute('owner-request.show', now()->addHours((int) config('privacy.request_link_ttl_hours')), ['token' => $token]);
    }

    public function cancelUrl(string $token, \DateTimeInterface $until): string
    {
        return URL::temporarySignedRoute('owner-request.cancel', $until, ['token' => $token]);
    }

    public function findOpen(string $token): ?OwnerAccountRequest
    {
        return OwnerAccountRequest::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('status', 'pending')
            ->where('requested_at', '>=', now()->subHours((int) config('privacy.request_link_ttl_hours')))
            ->first();
    }

    public function findScheduled(string $token): ?OwnerAccountRequest
    {
        return OwnerAccountRequest::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereIn('status', ['scheduled', 'blocked'])
            ->first();
    }

    /**
     * Izvršava POST. Jednokratno: drugi poziv za isti token ne nalazi otvoren zahtjev.
     *
     * @return array{request: OwnerAccountRequest, export: array<string, mixed>|null}|null
     */
    public function confirm(string $token): ?array
    {
        $request = $this->findOpen($token);

        if ($request === null) {
            return null;
        }

        $email = (string) $request->email();

        if ($request->kind === OwnerAccountRequest::KIND_EXPORT) {
            $bundle = $this->exporter->exportByEmail($email);
            $request->forceFill([
                'status' => 'executed',
                'confirmed_at' => now(),
                'executed_at' => now(),
                'email_encrypted' => null,
                'token_hash' => null,
                'result' => ['practices' => count($bundle['practices'])],
            ])->save();

            return ['request' => $request, 'export' => $bundle];
        }

        $request->forceFill([
            'status' => 'scheduled',
            'confirmed_at' => now(),
            'scheduled_for' => now()->addDays((int) config('privacy.deletion_grace_days')),
        ])->save();

        return ['request' => $request, 'export' => null];
    }

    public function cancel(string $token): bool
    {
        $request = $this->findScheduled($token);

        if ($request === null) {
            return false;
        }

        $request->forceFill([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'email_encrypted' => null,
            'token_hash' => null,
        ])->save();

        return true;
    }

    /**
     * Izvršava dospjela brisanja (grace istekao) i zatvara neiskorištene zahtjeve.
     *
     * @return array{executed: int, blocked: int, expired: int}
     */
    public function processDue(): array
    {
        $out = ['executed' => 0, 'blocked' => 0, 'expired' => 0];

        $due = OwnerAccountRequest::query()
            ->where('kind', OwnerAccountRequest::KIND_DELETE)
            ->whereIn('status', ['scheduled', 'blocked'])
            ->where('scheduled_for', '<=', now())
            ->get();

        foreach ($due as $request) {
            $email = $request->email();

            if ($email === null) {
                $request->forceFill(['status' => 'expired', 'token_hash' => null])->save();

                continue;
            }

            $summary = $this->anonymizer->anonymizeByEmail($email);

            if ($summary['blocked'] > 0) {
                $request->forceFill([
                    'status' => 'blocked',
                    'blocked_reason' => 'upcoming_appointments',
                    'scheduled_for' => now()->addDay(),
                    'result' => $summary,
                ])->save();
                $out['blocked']++;

                continue;
            }

            $request->forceFill([
                'status' => 'executed',
                'executed_at' => now(),
                'blocked_reason' => null,
                'email_encrypted' => null,
                'token_hash' => null,
                'result' => $summary,
            ])->save();
            $out['executed']++;
        }

        $out['expired'] = OwnerAccountRequest::query()
            ->where('status', 'pending')
            ->where('requested_at', '<', now()->subHours((int) config('privacy.request_link_ttl_hours')))
            ->update(['status' => 'expired', 'email_encrypted' => null, 'token_hash' => null]);

        return $out;
    }

    private function ownerExists(string $email): bool
    {
        foreach ($this->runner->organizationIds() as $organizationId) {
            $found = $this->runner->run($organizationId, fn () => $this->anonymizer->ownersByEmail($organizationId, $email) !== []);

            if ($found) {
                return true;
            }
        }

        return false;
    }
}
