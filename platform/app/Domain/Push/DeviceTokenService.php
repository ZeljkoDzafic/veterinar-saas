<?php

namespace App\Domain\Push;

use App\Models\Owner;
use App\Models\OwnerDeviceToken;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

/**
 * Registration and revocation of an owner's push tokens. Runs under the caller's RLS context
 * (portal: owner context, jobs: the practice context). The token is never logged or audited.
 */
final class DeviceTokenService
{
    public const PLATFORMS = ['android', 'ios'];

    public function register(Owner $owner, string $token, string $platform): OwnerDeviceToken
    {
        if (! in_array($platform, self::PLATFORMS, true) || $token === '' || strlen($token) > 4096) {
            throw new InvalidArgumentException('Neispravan push token ili platforma.');
        }
        $hash = hash('sha256', $token);

        $existing = OwnerDeviceToken::query()->where('owner_id', $owner->id)->where('token_hash', $hash)->whereNull('revoked_at')->first();
        if ($existing instanceof OwnerDeviceToken) {
            $existing->forceFill(['last_seen_at' => now(), 'platform' => $platform])->save();

            return $existing;
        }

        return OwnerDeviceToken::create([
            'organization_id' => $owner->organization_id,
            'owner_id' => $owner->id,
            'token_hash' => $hash,
            'token_enc' => Crypt::encryptString($token),
            'platform' => $platform,
            'last_seen_at' => now(),
        ]);
    }

    public function unregister(Owner $owner, string $token): bool
    {
        return OwnerDeviceToken::query()->where('owner_id', $owner->id)->where('token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')->update(['revoked_at' => now()]) > 0;
    }

    public function revokeAll(Owner $owner): int
    {
        return OwnerDeviceToken::query()->where('owner_id', $owner->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    public function hasActive(Owner $owner): bool
    {
        return OwnerDeviceToken::query()->where('owner_id', $owner->id)->whereNull('revoked_at')->exists();
    }

    /** @return list<array{id: int, token: string, platform: string}> decrypted, memory only */
    public function activeTokens(Owner $owner): array
    {
        $out = [];
        foreach (OwnerDeviceToken::query()->where('owner_id', $owner->id)->whereNull('revoked_at')->get() as $row) {
            $out[] = ['id' => (int) $row->id, 'token' => Crypt::decryptString($row->token_enc), 'platform' => $row->platform];
        }

        return $out;
    }

    public function revokeById(int $id): void
    {
        OwnerDeviceToken::query()->whereKey($id)->update(['revoked_at' => now()]);
    }
}
