<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Consent\ConsentSharingService;
use App\Domain\Notifications\Marketing\MarketingConsentService;
use App\Models\Animal;
use App\Models\Consent;
use App\Models\DataSharingRequest;
use App\Models\MarketingConsent;
use App\Support\Privacy\PrivacyAudit;
use App\Support\Tenancy\SystemContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * What the owner has agreed to, as the owner sees it (A-10): sharing the record with another
 * practice (cross-clinic, time-limited, revocable) and marketing messages (per purpose, versioned
 * notice text, revocable). Runs under the owner-scoped RLS context: the owner can read, create and
 * revoke only their own consent rows, in their own practice. Marketing consent is never implied by
 * a sharing consent or the reverse (they are separate tables and separate endpoints).
 */
class ConsentController extends PortalController
{
    public function __construct(
        private readonly ConsentSharingService $sharing,
        private readonly MarketingConsentService $marketing,
        private readonly PrivacyAudit $privacyAudit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Consent> $consents */
        $consents = Consent::query()->with('animal')->orderByDesc('granted_at')->limit(200)->get();

        return response()->json([
            'data' => $consents->map(fn (Consent $c) => [
                'id' => $c->id,
                'kind' => $this->sharing->isShare($c) ? 'share' : 'general',
                'animal' => $c->animal?->name,
                'animal_id' => $c->animal_id,
                'purpose' => $c->purpose,
                'access_purpose' => $c->metadata['access_purpose'] ?? null,
                'recipient_organization_id' => $this->sharing->isShare($c) ? $this->sharing->recipientOf($c) : null,
                'status' => $c->status,
                'granted_at' => $c->granted_at,
                'expires_at' => $c->expires_at,
                'revoked_at' => $c->revoked_at,
                'is_active' => $c->isActive(),
            ])->values(),
        ]);
    }

    /** Share one animal's record (chosen categories, limited time) with ANOTHER practice. */
    public function shareRecord(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);

        $validated = $request->validate([
            'recipient_organization_id' => ['required_without:recipient_practice', 'nullable', 'integer', 'min:1'],
            // W-16: the web form names the practice by its public directory slug (same as favorites).
            'recipient_practice' => ['required_without:recipient_organization_id', 'nullable', 'string', 'max:120'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', Rule::in(ConsentSharingService::CATEGORIES)],
            'purpose' => ['required', Rule::in(ConsentSharingService::PURPOSES)],
            'days' => ['nullable', 'integer', 'min:1', 'max:'.ConsentSharingService::MAX_DAYS],
        ]);

        // RLS: only the owner's own animal can be loaded; a foreign id is a plain 404.
        $animal = Animal::query()->findOrFail($animalId);
        // The recipient must be a practice listed in the public directory (not any internal id).
        $recipient = isset($validated['recipient_organization_id']) ? (int) $validated['recipient_organization_id'] : 0;
        if ($recipient === 0) {
            $recipient = (int) SystemContext::run(fn () => DB::table('organizations')
                ->where('slug', (string) $validated['recipient_practice'])->where('status', 'active')->value('id'));
        }
        $listed = $recipient > 0 && SystemContext::run(fn () => DB::table('directory_listings')
            ->where('organization_id', $recipient)->where('status', 'published')->exists()) === true;
        abort_unless($listed, 422, 'Ambulanta nije dostupna za dijeljenje.');

        try {
            $grants = $this->sharing->grant(
                $owner,
                $animal,
                $recipient,
                $validated['categories'],
                $validated['purpose'],
                isset($validated['days']) ? CarbonImmutable::now()->addDays((int) $validated['days']) : null,
                via: 'owner_portal',
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $grants->map(fn (Consent $c) => [
            'id' => $c->id,
            'purpose' => $c->purpose,
            'expires_at' => $c->expires_at,
        ])->values()], 201);
    }

    public function revoke(Request $request, string $id): JsonResponse
    {
        $owner = $this->owner($request);

        // Only the owner's own consent is visible to this query (RLS), so a foreign id is a 404.
        $consent = Consent::query()->where('status', 'active')->findOrFail($id);

        if ($this->sharing->isShare($consent)) {
            $this->sharing->revoke($consent, null, 'owner_revoked');
        } else {
            $consent->forceFill(['status' => 'revoked', 'revoked_at' => now(), 'revocation_reason' => 'owner_revoked'])->save();
            $this->privacyAudit->record($owner->organization_id, 'consent.revoked_by_owner', $consent, ['purpose' => $consent->purpose]);
        }

        return response()->json(['message' => 'Pristanak je povučen']);
    }

    public function marketing(Request $request): JsonResponse
    {
        $owner = $this->owner($request);

        return response()->json([
            'data' => collect(MarketingConsentService::NOTICE_VERSIONS)->map(function (string $version, string $purpose) use ($owner) {
                $active = $this->marketing->active($owner, $purpose);

                return [
                    'purpose' => $purpose,
                    'notice_version' => $version,
                    'granted' => $active !== null,
                    'granted_at' => $active?->granted_at,
                ];
            })->values(),
        ]);
    }

    public function grantMarketing(Request $request, string $purpose): JsonResponse
    {
        $owner = $this->owner($request);
        abort_unless(array_key_exists($purpose, MarketingConsentService::NOTICE_VERSIONS), 404);

        // The owner agrees to a specific version of the text that was shown; a stale client is refused.
        $validated = $request->validate([
            'notice_version' => ['required', 'string', Rule::in([MarketingConsentService::NOTICE_VERSIONS[$purpose]])],
        ]);

        $consent = $this->marketing->grant($owner, $purpose, MarketingConsent::SOURCE_PORTAL);

        return response()->json(['data' => [
            'purpose' => $consent->purpose,
            'notice_version' => $validated['notice_version'],
            'granted_at' => $consent->granted_at,
        ]], 201);
    }

    public function revokeMarketing(Request $request, string $purpose): JsonResponse
    {
        $owner = $this->owner($request);
        abort_unless(array_key_exists($purpose, MarketingConsentService::NOTICE_VERSIONS), 404);

        $this->marketing->revoke($owner, $purpose, MarketingConsent::SOURCE_PORTAL);

        return response()->json(['message' => 'Pristanak je povučen']);
    }

    public function dataSharingRequests(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, DataSharingRequest> $requests */
        $requests = DataSharingRequest::query()->with(['organization', 'targetOrganization', 'animal'])
            ->orderByDesc('requested_at')->limit(200)->get();

        return response()->json([
            'data' => $requests->map(fn (DataSharingRequest $r) => [
                'id' => $r->id,
                'from_organization' => $r->organization?->name,
                'to_organization' => $r->targetOrganization?->name,
                'animal' => $r->animal?->name,
                'requested_purposes' => $r->requested_purposes,
                'status' => $r->status,
                'requested_at' => $r->requested_at,
                'responded_at' => $r->responded_at,
                'access_granted_at' => $r->access_granted_at,
            ])->values(),
        ]);
    }
}
