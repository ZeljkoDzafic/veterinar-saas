<?php

declare(strict_types=1);

namespace App\Domain\Livestock;

use App\Models\LabSample;
use App\Models\WithdrawalConfirmation;
use Carbon\CarbonImmutable;

/**
 * OP-13: što ordinacija treba vidjeti na jednom mjestu o stadu: karence koje još traju (i ističu uskoro) i uzorci koji čekaju
 * (primljeni/u radu/poslani u laboratorij predugo, ili gotovi a neoslobođeni vlasniku). Samo pregled za osoblje; karencu upisuje i
 * potvrđuje veterinar, a ovo NIJE pravni savjet ni potvrda roka. Radi u RLS kontekstu tekuće ambulante.
 */
final class StaffLivestockOverview
{
    /** @return list<array{id: int, product: string, subject: string, until: CarbonImmutable, kind: string, days_left: int}> */
    public function withdrawalsEndingSoon(int $days = 7, int $limit = 15): array
    {
        $now = CarbonImmutable::now();
        $horizon = $now->addDays($days);
        $out = [];

        WithdrawalConfirmation::query()->with(['farm', 'herd', 'animal'])
            ->where(fn ($q) => $q->where(fn ($w) => $w->whereNotNull('meat_until')->where('meat_until', '>', $now)->where('meat_until', '<=', $horizon))
                ->orWhere(fn ($w) => $w->whereNotNull('milk_until')->where('milk_until', '>', $now)->where('milk_until', '<=', $horizon))
                ->orWhere(fn ($w) => $w->whereNotNull('eggs_until')->where('eggs_until', '>', $now)->where('eggs_until', '<=', $horizon)))
            ->orderBy('id', 'desc')->limit(100)->get()
            ->each(function (WithdrawalConfirmation $w) use (&$out, $now, $horizon): void {
                foreach (['meat' => $w->meat_until, 'milk' => $w->milk_until, 'eggs' => $w->eggs_until] as $kind => $until) {
                    if ($until !== null && $until->greaterThan($now) && $until->lessThanOrEqualTo($horizon)) {
                        $u = CarbonImmutable::instance($until);
                        $out[] = [
                            'id' => $w->id,
                            'product' => $w->product_name,
                            'subject' => strval(data_get($w, 'herd.name') ?? data_get($w, 'farm.name') ?? data_get($w, 'animal.name') ?? ''),
                            'until' => $u,
                            'kind' => $kind,
                            'days_left' => max(1, (int) ceil($now->floatDiffInDays($u))),
                        ];
                    }
                }
            });
        usort($out, fn (array $a, array $b): int => $a['until'] <=> $b['until']);

        return array_slice($out, 0, $limit);
    }

    /**
     * @return array{waiting: list<array{id: int, code: string, type: string, status: string, days: int}>, unreleased: list<array{id: int, code: string, type: string, days: int}>}
     */
    public function samples(int $waitingDays = 3, int $limit = 15): array
    {
        $now = CarbonImmutable::now();
        $waiting = LabSample::query()->whereIn('status', ['received', 'in_progress', 'sent_to_lab'])
            ->where('collected_at', '<=', $now->subDays($waitingDays))->orderBy('collected_at')->limit($limit)->get()
            ->map(fn (LabSample $s): array => ['id' => $s->id, 'code' => $s->sample_code, 'type' => $s->sample_type, 'status' => $s->status, 'days' => (int) floor(CarbonImmutable::instance($s->collected_at)->diffInDays($now))])->values()->all();
        $unreleased = LabSample::query()->where('status', 'completed')->where('released_to_owner', false)
            ->orderBy('reported_at')->limit($limit)->get()
            ->map(fn (LabSample $s): array => ['id' => $s->id, 'code' => $s->sample_code, 'type' => $s->sample_type, 'days' => (int) floor(CarbonImmutable::instance($s->reported_at ?? $s->collected_at)->diffInDays($now))])->values()->all();

        return ['waiting' => $waiting, 'unreleased' => $unreleased];
    }
}
