<?php

namespace App\Http\Controllers\Public;

use App\Domain\Pets\PetProfileService;
use App\Domain\Pets\PublicPetPresenter;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Javni profil ljubimca iz QR koda. Minimum podataka (PublicPetPresenter) i nikad podaci vlasnika;
 * nepoznat, isključen ili rotiran token je uvijek isti 404. Bez keša i bez indeksiranja.
 */
class PetProfileController extends Controller
{
    public function __construct(private readonly PetProfileService $profiles) {}

    public function json(string $token): JsonResponse
    {
        return response()->json(['data' => $this->payload($token)])->withHeaders($this->headers());
    }

    /** `GET /pet/{token}`: ista stranica za čovjeka koji skenira QR. */
    public function page(Request $request, string $token): Response|JsonResponse
    {
        if ($request->wantsJson()) {
            return $this->json($token);
        }

        return response()->view('public.pet-profile', ['pet' => $this->payload($token)])->withHeaders($this->headers());
    }

    /** @return array<string, mixed> */
    private function payload(string $token): array
    {
        $profile = $this->profiles->findEnabledByToken($token);
        abort_if($profile === null, 404);

        $profile->load(['animal.species', 'animal.breed', 'organization']);
        abort_if($profile->animal === null || $profile->animal->status === 'deceased', 404);

        return [
            'pet' => PublicPetPresenter::pet($profile->animal, $profile->show_name, $profile->show_microchip),
            'contact' => PublicPetPresenter::practice($profile->organization),
        ];
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer'];
    }
}
