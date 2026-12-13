<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Billing\Deposits\DepositService;
use App\Domain\Billing\DepositsPackagesFeature;
use App\Models\AppointmentDeposit;
use App\Models\OwnerPackage;
use App\Models\OwnerPackageRedemption;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * E-02: vlasnik vidi SVOJE depozite i pakete (samo čitanje + status). Izolaciju drži owner-scoped RLS (SELECT politike
 * iz migracije 0110 za `appointment_deposits`, `owner_packages`, `owner_package_redemptions`); upiti ovdje su drugi sloj.
 * Vlasnik ne može ništa upisati ni platiti kroz API: uplata je na recepciji dok provajder nije odabran, a stanje depozita i
 * paketa mijenja samo osoblje/sweep. 404 dok funkcija nije uključena za ambulantu (kao push uređaji).
 */
class DepositsPackagesController extends PortalController
{
    private const LIMIT = 100;

    public function deposits(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $this->ensureEnabled($owner->organization_id);

        /** @var Collection<int, AppointmentDeposit> $rows */
        $rows = AppointmentDeposit::query()->with('appointment.service')->orderByDesc('id')->limit(self::LIMIT)->get();
        $online = app(DepositService::class)->gatewayAvailable();

        return response()->json(['data' => $rows->map(fn (AppointmentDeposit $d) => [
            'id' => $d->id,
            'appointment_id' => $d->appointment_id,
            'starts_at' => data_get($d, 'appointment.starts_at'),
            'service' => data_get($d, 'appointment.service.name'),
            'amount' => number_format((float) $d->amount, 2, '.', ''),
            'currency' => $d->currency,
            'status' => $d->status,
            'due_at' => $d->due_at,
            'paid_at' => $d->paid_at,
            'refund_amount' => $d->refund_amount !== null ? number_format((float) $d->refund_amount, 2, '.', '') : null,
            'resolution' => $d->resolution,
            'pay_at_reception' => $d->status === AppointmentDeposit::PENDING,
            'pay_online' => $d->status === AppointmentDeposit::PENDING && $online,
        ])->values()]);
    }

    public function packages(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $this->ensureEnabled($owner->organization_id);

        /** @var Collection<int, OwnerPackage> $rows */
        $rows = OwnerPackage::query()->orderByDesc('id')->limit(self::LIMIT)->get();
        $redemptions = OwnerPackageRedemption::query()->whereIn('owner_package_id', $rows->pluck('id'))->orderBy('redeemed_at')->get()->groupBy('owner_package_id');

        return response()->json(['data' => $rows->map(fn (OwnerPackage $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'status' => $p->status,
            'sessions_total' => $p->sessions_total,
            'sessions_used' => $p->sessions_used,
            'sessions_left' => $p->sessionsLeft(),
            'purchased_at' => $p->purchased_at,
            'activated_at' => $p->activated_at,
            'expires_at' => $p->expires_at,
            'price_paid' => $p->price_paid !== null ? number_format((float) $p->price_paid, 2, '.', '') : null,
            'currency' => $p->currency,
            'refund_amount' => $p->refund_amount !== null ? number_format((float) $p->refund_amount, 2, '.', '') : null,
            'redemptions' => ($redemptions[$p->id] ?? collect())->map(fn (OwnerPackageRedemption $r) => [
                'appointment_id' => $r->appointment_id, 'redeemed_at' => $r->redeemed_at, 'reversed' => $r->reversed_at !== null,
            ])->values(),
        ])->values()]);
    }

    private function ensureEnabled(int $organizationId): void
    {
        abort_unless(app(DepositsPackagesFeature::class)->enabledFor($organizationId), 404);
    }
}
