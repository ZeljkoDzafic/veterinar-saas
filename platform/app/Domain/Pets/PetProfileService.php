<?php

namespace App\Domain\Pets;

use App\Models\Animal;
use App\Models\AnimalPublicProfile;
use App\Models\Owner;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Javni QR profil ljubimca (opt-in, opoziv, rotacija tokena). Token je nasumičnih 192 bita, u bazi
 * se traži preko SHA-256 (`token_hash`), a sam token je šifrovan (cast) samo da bi vlasnik mogao
 * ponovo prikazati QR. Token nikad ne ide u audit ni log (AuditLogger ga ionako redigira).
 */
class PetProfileService
{
    public function profileFor(Owner $owner, Animal $animal): ?AnimalPublicProfile
    {
        return AnimalPublicProfile::query()->where('owner_id', $owner->id)->where('animal_id', $animal->id)->first();
    }

    /** @param  array{show_name?: bool, show_microchip?: bool}  $options */
    public function enable(Owner $owner, Animal $animal, array $options): AnimalPublicProfile
    {
        $profile = $this->profileFor($owner, $animal);
        $flags = [
            'show_name' => (bool) ($options['show_name'] ?? $profile?->show_name ?? false),
            'show_microchip' => (bool) ($options['show_microchip'] ?? $profile?->show_microchip ?? false),
        ];

        if ($profile === null) {
            $token = $this->newToken();

            return AnimalPublicProfile::create([
                'organization_id' => $owner->organization_id, 'owner_id' => $owner->id, 'animal_id' => $animal->id,
                'token' => $token, 'token_hash' => hash('sha256', $token), 'is_enabled' => true,
            ] + $flags);
        }

        $profile->update(['is_enabled' => true, 'disabled_at' => null] + $flags);

        return $profile;
    }

    public function rotate(AnimalPublicProfile $profile): AnimalPublicProfile
    {
        $token = $this->newToken();
        $profile->update(['token' => $token, 'token_hash' => hash('sha256', $token), 'rotated_at' => now(), 'is_enabled' => true, 'disabled_at' => null]);

        return $profile;
    }

    public function disable(AnimalPublicProfile $profile): AnimalPublicProfile
    {
        $profile->update(['is_enabled' => false, 'disabled_at' => now()]);

        return $profile;
    }

    public function url(AnimalPublicProfile $profile): string
    {
        return rtrim((string) config('app.url'), '/').'/pet/'.$profile->token;
    }

    public function qrSvg(AnimalPublicProfile $profile): string
    {
        return (string) QrCode::format('svg')->size(240)->margin(1)->generate($this->url($profile));
    }

    /** Pretraga po tokenu (u sistemskom kontekstu, javni tok); samo uključen profil. */
    public function findEnabledByToken(string $token): ?AnimalPublicProfile
    {
        if (preg_match('/^[0-9a-f]{48}$/', $token) !== 1) {
            return null;
        }

        return AnimalPublicProfile::withoutGlobalScopes()
            ->where('token_hash', hash('sha256', $token))->where('is_enabled', true)->first();
    }

    private function newToken(): string
    {
        return bin2hex(random_bytes(24));
    }
}
