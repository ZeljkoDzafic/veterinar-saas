<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Models\AppointmentDeposit;
use App\Models\OwnerPackage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * E-02: izvještaj o depozitima i paketima za tekuću ambulantu (RLS kontekst postavlja pozivalac). Samo brojevi i iznosi iz
 * evidencije, bez imena vlasnika; iznosi se NE sabiraju preko valuta. Ništa ovdje ne mijenja stanje.
 *
 * Depoziti se broje po datumu nastanka (`created_at`), paketi po datumu kupovine (`purchased_at`).
 */
final class DepositsPackagesReport
{
    /**
     * @return array{
     *   deposits: list<array{status: string, currency: string, count: int, amount: string}>,
     *   deposits_open: array{pending: int, refund_pending: int},
     *   packages: list<array{status: string, currency: string, count: int, paid: string}>,
     *   package_sessions: array{used: int, left: int},
     *   packages_expiring: int,
     *   credit_note_drafts: int,
     * }
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to, int $expiringDays = 30): array
    {
        $deposits = AppointmentDeposit::query()->whereBetween('created_at', [$from, $to])
            ->select('status', 'currency', DB::raw('count(*) as n'), DB::raw('sum(amount) as total'))->groupBy('status', 'currency')
            ->orderBy('currency')->orderBy('status')->get()
            ->map(fn ($r): array => ['status' => (string) $r->status, 'currency' => trim((string) $r->currency), 'count' => (int) $r->n, 'amount' => number_format((float) $r->total, 2, '.', '')])->values()->all();

        $packages = OwnerPackage::query()->whereBetween('purchased_at', [$from, $to])
            ->select('status', 'currency', DB::raw('count(*) as n'), DB::raw('coalesce(sum(price_paid), 0) as total'))->groupBy('status', 'currency')
            ->orderBy('currency')->orderBy('status')->get()
            ->map(fn ($r): array => ['status' => (string) $r->status, 'currency' => trim((string) $r->currency), 'count' => (int) $r->n, 'paid' => number_format((float) $r->total, 2, '.', '')])->values()->all();

        $active = OwnerPackage::query()->where('status', OwnerPackage::ACTIVE);

        return [
            'deposits' => $deposits,
            // open work that is independent of the period: money waiting to arrive, refunds waiting for staff to confirm
            'deposits_open' => [
                'pending' => AppointmentDeposit::query()->where('status', AppointmentDeposit::PENDING)->count(),
                'refund_pending' => AppointmentDeposit::query()->where('status', AppointmentDeposit::REFUND_PENDING)->count(),
            ],
            'packages' => $packages,
            'package_sessions' => [
                'used' => (int) (clone $active)->sum('sessions_used'),
                'left' => (int) (clone $active)->selectRaw('coalesce(sum(sessions_total - sessions_used), 0) as left_total')->value('left_total'),
            ],
            'packages_expiring' => (clone $active)->whereNotNull('expires_at')->whereBetween('expires_at', [CarbonImmutable::now(), CarbonImmutable::now()->addDays($expiringDays)])->count(),
            'credit_note_drafts' => (int) DB::table('invoices')->where('type', 'credit_note')->where('status', 'draft')->whereNull('deleted_at')->whereBetween('created_at', [$from, $to])->count(),
        ];
    }

    /** @return list<array<string, string|int>> flat rows for a CSV export */
    public function csvRows(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $s = $this->summary($from, $to);
        $rows = [];
        foreach ($s['deposits'] as $d) {
            $rows[] = ['section' => 'deposits', 'status' => $d['status'], 'currency' => $d['currency'], 'count' => $d['count'], 'amount' => $d['amount']];
        }
        foreach ($s['packages'] as $p) {
            $rows[] = ['section' => 'packages', 'status' => $p['status'], 'currency' => $p['currency'], 'count' => $p['count'], 'amount' => $p['paid']];
        }

        return $rows;
    }
}
