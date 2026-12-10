<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;

/**
 * Base for authenticated owner-portal controllers (A-10). Everything reachable here runs behind
 * `auth:portal` + `portal.owner`: the principal IS the Owner row, the database context carries only
 * that owner id, and RLS exposes only that owner's rows. Controllers therefore never accept an
 * owner or organization id from the client and never need an organization context.
 */
abstract class PortalController extends Controller
{
    protected function owner(Request $request): Owner
    {
        $owner = $request->user('portal');
        abort_unless($owner instanceof Owner, 403);

        return $owner;
    }

    /**
     * Audit of an owner action or read (append-only trail, ids and counts only, no content).
     *
     * @param  array<string, mixed>  $metadata
     */
    protected function audit(Owner $owner, string $event, array $metadata = []): void
    {
        app(AuditLogger::class)->record(
            $event,
            null,
            ['owner_id' => $owner->id] + $metadata,
            organizationId: $owner->organization_id,
            entityType: 'owners',
            entityId: $owner->id,
        );
    }
}
