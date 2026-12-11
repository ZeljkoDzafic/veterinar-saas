<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Pets\PetProfileService;
use App\Models\Animal;
use App\Models\AnimalPublicProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Javni QR profil ljubimca koji vlasnik sam uključuje (spec 006, P0-9). Isključen je dok ga vlasnik
 * ne uključi; može se opozvati ili mu se rotirati token. Vlasnik upravlja samo svojim ljubimcima
 * (vlasnička RLS politika + WITH CHECK nad ljubimcima vlasnika).
 */
class PetProfileController extends PortalController
{
    public function __construct(private readonly PetProfileService $profiles) {}

    public function show(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $animal = $this->animal($animalId);
        $profile = $this->profiles->profileFor($owner, $animal);

        return response()->json(['data' => $this->present($profile)]);
    }

    public function update(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $animal = $this->animal($animalId);
        $v = $request->validate(['show_name' => ['nullable', 'boolean'], 'show_microchip' => ['nullable', 'boolean']]);

        $profile = $this->profiles->enable($owner, $animal, $v);
        $this->audit($owner, 'portal.pet_profile_enabled', ['animal_id' => $animal->id]);

        return response()->json(['data' => $this->present($profile)]);
    }

    public function rotate(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $profile = $this->profiles->profileFor($owner, $this->animal($animalId));
        if ($profile === null) {
            return response()->json(['message' => __('mobile.qr.not_enabled')], 404);
        }
        $this->profiles->rotate($profile);
        $this->audit($owner, 'portal.pet_profile_rotated', ['animal_id' => (int) $animalId]);

        return response()->json(['data' => $this->present($profile)]);
    }

    public function destroy(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $profile = $this->profiles->profileFor($owner, $this->animal($animalId));
        if ($profile === null) {
            return response()->json(['message' => __('mobile.qr.not_enabled')], 404);
        }
        $this->profiles->disable($profile);
        $this->audit($owner, 'portal.pet_profile_disabled', ['animal_id' => (int) $animalId]);

        return response()->json(['data' => $this->present($profile)]);
    }

    private function animal(string $id): Animal
    {
        return Animal::query()->findOrFail($id); // vlasnički RLS: samo vlastiti ljubimci
    }

    /** @return array<string, mixed> */
    private function present(?AnimalPublicProfile $profile): array
    {
        if ($profile === null) {
            return ['enabled' => false, 'show_name' => false, 'show_microchip' => false, 'url' => null, 'qr_svg' => null];
        }

        return [
            'enabled' => $profile->is_enabled,
            'show_name' => $profile->show_name,
            'show_microchip' => $profile->show_microchip,
            'url' => $profile->is_enabled ? $this->profiles->url($profile) : null,
            'qr_svg' => $profile->is_enabled ? $this->profiles->qrSvg($profile) : null,
            'rotated_at' => $profile->rotated_at,
        ];
    }
}
