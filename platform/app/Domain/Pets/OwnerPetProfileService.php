<?php

declare(strict_types=1);

namespace App\Domain\Pets;

use App\Models\Animal;
use App\Models\AnimalOwnerProfile;
use App\Models\Owner;
use App\Support\Images\SafeJpeg;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * TB-14 (ADR-0023): what an owner may change about his pet. Everything goes into `animal_owner_profiles`, which the
 * owner's RLS context can write for his own animals only; the practice's `animals` row is never touched.
 *
 * Owner-editable: display name (a nickname, never replaces `animals.name`), owner notes, contact preferences, photo.
 * NOT owner-editable (practice record): name, microchip, passport, species, breed, sex, date of birth, weight,
 * medical alerts, clinical notes. A correction of those is a request to the practice (a phone call), not a write.
 */
final class OwnerPetProfileService
{
    public const DISK = 'local';

    public const CHANNELS = ['any', 'phone', 'sms', 'viber', 'whatsapp', 'email'];

    public function profileFor(Animal $animal): ?AnimalOwnerProfile
    {
        return AnimalOwnerProfile::query()->where('animal_id', $animal->id)->first(); // owner RLS: own animals only
    }

    /**
     * @param  array{display_name?: string|null, owner_notes?: string|null, contact_preferences?: array{channel?: string, reminders?: bool}|null}  $input
     * @return array{profile: AnimalOwnerProfile, changed: list<string>}
     */
    public function update(Owner $owner, Animal $animal, array $input): array
    {
        $profile = $this->profileFor($animal) ?? new AnimalOwnerProfile(['organization_id' => $owner->organization_id, 'animal_id' => $animal->id]);
        $changed = [];

        foreach (['display_name', 'owner_notes'] as $field) {
            if (array_key_exists($field, $input)) {
                $value = $this->clean($input[$field]);
                if ($value !== $profile->{$field}) {
                    $profile->{$field} = $value;
                    $changed[] = $field;
                }
            }
        }
        if (array_key_exists('contact_preferences', $input)) {
            $prefs = $input['contact_preferences'] === null ? null : [
                'channel' => $input['contact_preferences']['channel'] ?? 'any',
                'reminders' => $input['contact_preferences']['reminders'] ?? true,
            ];
            if ($prefs !== $profile->contact_preferences) {
                $profile->contact_preferences = $prefs;
                $changed[] = 'contact_preferences';
            }
        }

        if ($changed !== [] || ! $profile->exists) {
            $profile->owner_id = $owner->id;
            $profile->save();
        }

        return ['profile' => $profile, 'changed' => $changed];
    }

    /** @throws OwnerPetProfileException */
    public function storePhoto(Owner $owner, Animal $animal, UploadedFile $file): AnimalOwnerProfile
    {
        $maxBytes = (int) config('portal.pet_photo.max_bytes', 4 * 1024 * 1024);
        $size = $file->getSize();
        $raw = $file->isValid() && $size !== false && $size > 0 && $size <= $maxBytes ? (string) file_get_contents($file->getRealPath()) : '';
        if ($raw === '') {
            throw new OwnerPetProfileException('invalid');
        }
        $jpeg = SafeJpeg::fromUpload($raw, (int) config('portal.pet_photo.max_pixels', 16_000_000), (int) config('portal.pet_photo.max_side', 1280));
        if ($jpeg === null) {
            throw new OwnerPetProfileException('type');
        }

        $profile = $this->update($owner, $animal, [])['profile'];
        $path = 'pet-photos/'.$animal->organization_id.'/'.$animal->id.'.jpg';
        Storage::disk(self::DISK)->put($path, $jpeg);
        $profile->forceFill(['photo_path' => $path, 'photo_updated_at' => now(), 'owner_id' => $owner->id])->save();

        return $profile;
    }

    public function removePhoto(Owner $owner, AnimalOwnerProfile $profile): void
    {
        if ($profile->photo_path !== null) {
            Storage::disk(self::DISK)->delete($profile->photo_path);
            $profile->forceFill(['photo_path' => null, 'photo_updated_at' => null, 'owner_id' => $owner->id])->save();
        }
    }

    /** @return string|null binary JPEG of the pet's photo */
    public function readPhoto(?AnimalOwnerProfile $profile): ?string
    {
        if ($profile === null || $profile->photo_path === null || ! Storage::disk(self::DISK)->exists($profile->photo_path)) {
            return null;
        }

        return Storage::disk(self::DISK)->get($profile->photo_path);
    }

    /** @return array<string, mixed> */
    public function present(?AnimalOwnerProfile $profile): array
    {
        $default = ['channel' => 'any', 'reminders' => true];
        if ($profile === null) {
            return ['display_name' => null, 'owner_notes' => null, 'contact_preferences' => $default, 'has_photo' => false];
        }

        return [
            'display_name' => $profile->display_name,
            'owner_notes' => $profile->owner_notes,
            'contact_preferences' => $profile->contact_preferences ?: $default,
            'has_photo' => $profile->photo_path !== null,
        ];
    }

    private function clean(mixed $value): ?string
    {
        $text = is_string($value) ? trim(strip_tags($value)) : '';

        return $text === '' ? null : $text;
    }
}
