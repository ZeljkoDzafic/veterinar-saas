<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Pets\OwnerPetProfileException;
use App\Domain\Pets\OwnerPetProfileService;
use App\Models\Animal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * TB-14 (ADR-0023): the owner edits his part of a pet profile. The animal is found through the owner RLS context (a
 * foreign animal is a 404), the write goes to `animal_owner_profiles` (owner RLS policy, no write right on `animals`),
 * and every change is audited with ids and field names only, never the content.
 */
class OwnerPetProfileController extends PortalController
{
    /** Practice-owned columns: sending any of them is a 422, not a silent ignore. */
    private const PRACTICE_FIELDS = [
        'name', 'microchip', 'passport_number', 'species_id', 'breed_id', 'sex', 'date_of_birth', 'date_of_death',
        'weight_kg', 'status', 'notes', 'medical_alerts', 'is_sterilized', 'owner_id', 'organization_id',
    ];

    public function __construct(private readonly OwnerPetProfileService $profiles) {}

    public function show(Request $request, string $animalId): JsonResponse
    {
        $this->owner($request);
        $animal = $this->animal($animalId);

        return response()->json(['data' => $this->profiles->present($this->profiles->profileFor($animal))]);
    }

    public function update(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $animal = $this->animal($animalId);
        $rules = [
            'display_name' => ['sometimes', 'nullable', 'string', 'max:80'],
            'owner_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contact_preferences' => ['sometimes', 'nullable', 'array:channel,reminders'],
            'contact_preferences.channel' => ['sometimes', Rule::in(OwnerPetProfileService::CHANNELS)],
            'contact_preferences.reminders' => ['sometimes', 'boolean'],
        ];
        foreach (self::PRACTICE_FIELDS as $field) {
            $rules[$field] = ['prohibited'];
        }
        $v = $request->validate($rules);

        $result = $this->profiles->update($owner, $animal, $v);
        if ($result['changed'] !== []) {
            $this->audit($owner, 'portal.pet_owner_profile_updated', ['animal_id' => $animal->id, 'fields' => $result['changed']]);
        }

        return response()->json(['data' => $this->profiles->present($result['profile'])]);
    }

    public function photo(Request $request, string $animalId): Response
    {
        $this->owner($request);
        $jpeg = $this->profiles->readPhoto($this->profiles->profileFor($this->animal($animalId)));
        abort_if($jpeg === null, 404);

        return response($jpeg, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function storePhoto(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $animal = $this->animal($animalId);
        $request->validate(['photo' => ['required', 'file', 'max:'.(int) ceil((int) config('portal.pet_photo.max_bytes', 4 * 1024 * 1024) / 1024)]]);

        try {
            $profile = $this->profiles->storePhoto($owner, $animal, $request->file('photo'));
        } catch (OwnerPetProfileException $e) {
            return response()->json(['message' => __('owner_pet.photo.'.$e->getMessage())], 422);
        }
        $this->audit($owner, 'portal.pet_photo_set', ['animal_id' => $animal->id]);

        return response()->json(['data' => $this->profiles->present($profile)]);
    }

    public function removePhoto(Request $request, string $animalId): JsonResponse
    {
        $owner = $this->owner($request);
        $animal = $this->animal($animalId);
        $profile = $this->profiles->profileFor($animal);
        if ($profile !== null && $profile->photo_path !== null) {
            $this->profiles->removePhoto($owner, $profile);
            $this->audit($owner, 'portal.pet_photo_removed', ['animal_id' => $animal->id]);
        }

        return response()->json(['data' => $this->profiles->present($profile?->refresh())]);
    }

    private function animal(string $id): Animal
    {
        return Animal::query()->findOrFail($id); // owner RLS: only the owner's own (or linked) animals
    }
}
