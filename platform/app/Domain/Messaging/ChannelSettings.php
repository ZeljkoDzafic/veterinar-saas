<?php

namespace App\Domain\Messaging;

use App\Domain\Billing\Plans\EntitlementService;
use App\Models\OrganizationChannelSetting;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantScope;

/**
 * Practice-level switch for a channel the PLATFORM has enabled. No row = on (the platform flag is the
 * gate). The practice can only narrow, never widen: it cannot turn on what the platform did not.
 * Holds no secrets.
 */
final class ChannelSettings
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function enabledFor(int $organizationId, string $channel): bool
    {
        // D-01: kanal mora biti u planu ambulante (`channel_sms`, ...); iza zastavice `plan_entitlements`.
        if (in_array($channel, ['sms', 'viber', 'whatsapp', 'telegram'], true) && ! app(EntitlementService::class)->can($organizationId, 'channel_'.$channel)) {
            return false;
        }

        $row = OrganizationChannelSetting::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $organizationId)->where('channel', $channel)->first();

        return $row === null || $row->enabled;
    }

    public function set(int $organizationId, string $channel, bool $enabled, ?int $userId = null): void
    {
        OrganizationChannelSetting::query()->withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['organization_id' => $organizationId, 'channel' => $channel],
            ['enabled' => $enabled, 'updated_by_user_id' => $userId],
        );
        $this->audit->record('organization.channel_setting_changed', null, ['channel' => $channel, 'enabled' => $enabled], organizationId: $organizationId, userId: $userId, entityType: 'organization_channel_settings');
    }
}
