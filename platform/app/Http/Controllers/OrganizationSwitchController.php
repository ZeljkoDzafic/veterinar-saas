<?php

namespace App\Http\Controllers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationSwitchController extends Controller
{
    /**
     * Select the active organization among the caller's own memberships. A foreign or
     * nonexistent organization id yields the identical 404 (no probing of ids, A-01).
     */
    public function __invoke(Request $request, TenantContext $tenant): JsonResponse
    {
        $id = $request->input('organization_id');
        abort_unless(is_numeric($id) && $tenant->switchTo((int) $id), 404);

        return response()->json(['data' => ['organization_id' => (int) $id]]);
    }
}
