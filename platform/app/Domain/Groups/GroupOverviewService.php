<?php

namespace App\Domain\Groups;

use App\Domain\Scheduling\AppointmentStatuses;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SystemContext;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Pregled grupacije za centralu: SAMO agregati po jedinicama (brojevi termina po statusu, aktivni
 * veterinari, serije kojima ističe rok), nikad redovi sa klinickim ili licnim podacima. Centrala
 * NE dobija citanje kartona, vlasnika ni zivotinja jedinica: to ostaje iza RLS-a i saglasnosti.
 *
 * Citanje preko granice tenanta je jedini razlog za SystemContext ovdje; ulaz je ogranicen:
 *  1. korisnik mora imati pravo `group.overview` na centralu (org_admin/group_admin, tip headquarters),
 *  2. centrala mora biti TEKUCI tenant (ne proizvoljan id iz zahtjeva),
 *  3. jedinice se biraju iskljucivo po parent_id = id centrale,
 *  4. vraca se samo allow-lista kolona (id, naziv, tip, grad, status) i brojevi.
 */
class GroupOverviewService
{
    public function __construct(private readonly TenantContext $tenants, private readonly AuditLogger $audit) {}

    /**
     * @return list<array{id: int, name: string, type: string, city: ?string, status: string, appointments_total: int, appointments_by_status: array<string, int>, active_practitioners: int, warehouses: int, batches_expiring: int, batches_expired_in_stock: int}>
     *
     * @throws AuthorizationException
     */
    public function overview(User $actor, Organization $headquarters, CarbonInterface $from, CarbonInterface $to, int $expiryDays = 30): array
    {
        Gate::forUser($actor)->authorize('group.overview', $headquarters);

        if ((string) $this->tenants->getTenantId() !== (string) $headquarters->getKey()) {
            throw new AuthorizationException(__('groups.errors.not_current_tenant'));
        }

        $hqId = (int) $headquarters->getKey();

        $rows = SystemContext::run(function () use ($hqId, $from, $to, $expiryDays): array {
            $units = DB::table('organizations')
                ->where('parent_id', $hqId)
                ->whereNull('deleted_at')
                ->whereIn('organization_type', Organization::TYPE_UNITS)
                ->orderBy('organization_type')->orderBy('name')
                ->get(['id', 'name', 'organization_type', 'city', 'status']);

            $ids = $units->pluck('id')->all();
            if ($ids === []) {
                return [];
            }

            $appointments = DB::table('appointments')
                ->whereIn('organization_id', $ids)->whereNull('deleted_at')
                ->whereBetween('starts_at', [$from, $to])
                ->selectRaw('organization_id, status, count(*) as total')->groupBy('organization_id', 'status')->get();

            $practitioners = DB::table('practitioners')
                ->whereIn('organization_id', $ids)->whereNull('deleted_at')->where('is_active', true)
                ->selectRaw('organization_id, count(*) as total')->groupBy('organization_id')->pluck('total', 'organization_id');

            $warehouses = DB::table('warehouses')
                ->whereIn('organization_id', $ids)->whereNull('deleted_at')
                ->selectRaw('organization_id, count(*) as total')->groupBy('organization_id')->pluck('total', 'organization_id');

            $expiring = DB::table('inventory_batches')
                ->whereIn('organization_id', $ids)->whereNull('deleted_at')->where('status', 'active')->where('quantity_remaining', '>', 0)
                ->whereBetween('expiry_date', [now()->toDateString(), now()->addDays($expiryDays)->toDateString()])
                ->selectRaw('organization_id, count(*) as total')->groupBy('organization_id')->pluck('total', 'organization_id');

            $expired = DB::table('inventory_batches')
                ->whereIn('organization_id', $ids)->whereNull('deleted_at')->where('status', 'active')->where('quantity_remaining', '>', 0)
                ->where('expiry_date', '<', now()->toDateString())
                ->selectRaw('organization_id, count(*) as total')->groupBy('organization_id')->pluck('total', 'organization_id');

            return $units->map(function ($unit) use ($appointments, $practitioners, $warehouses, $expiring, $expired): array {
                $byStatus = array_fill_keys(AppointmentStatuses::ALL, 0);
                foreach ($appointments->where('organization_id', $unit->id) as $row) {
                    $byStatus[(string) $row->status] = (int) $row->total;
                }

                return [
                    'id' => (int) $unit->id,
                    'name' => (string) $unit->name,
                    'type' => (string) $unit->organization_type,
                    'city' => $unit->city !== null ? (string) $unit->city : null,
                    'status' => (string) $unit->status,
                    'appointments_total' => array_sum($byStatus),
                    'appointments_by_status' => $byStatus,
                    'active_practitioners' => (int) ($practitioners[$unit->id] ?? 0),
                    'warehouses' => (int) ($warehouses[$unit->id] ?? 0),
                    'batches_expiring' => (int) ($expiring[$unit->id] ?? 0),
                    'batches_expired_in_stock' => (int) ($expired[$unit->id] ?? 0),
                ];
            })->all();
        });

        $this->audit->record('group.overview_viewed', $headquarters, ['units' => count($rows)]);

        return $rows;
    }
}
