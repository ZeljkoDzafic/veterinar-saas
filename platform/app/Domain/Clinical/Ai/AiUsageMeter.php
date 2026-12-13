<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * E-04: ograničenje i brojač AI nacrta PO AMBULANTI.
 *  - minutni limit po korisniku i po ambulanti (RateLimiter, kratkotrajan, u kešu),
 *  - dnevni limit po ambulanti (`ai_usage_daily.requests`, UTC dan, `ai.note_draft.daily_limit_per_practice`, 0 = bez),
 *  - trajni brojač zahtjeva, odbijenih nacrta, grešaka, znakova i tokena (tokeni od provajdera, inače procjena znakovi/4).
 * Brojači ne nose tekst, životinju, vlasnika ni korisnika. Novčani iznos se NE računa u kodu: cijena po milion tokena je
 * konfiguracija (`ai.note_draft.cost_per_million_tokens`, null zadano) koju ispunjava vlasnik proizvoda.
 */
final class AiUsageMeter
{
    public function dailyLimit(): int
    {
        return max(0, (int) config('ai.note_draft.daily_limit_per_practice', 0));
    }

    /**
     * Prije poziva provajdera: baca AiRateLimitedException kad je prekoračen minutni ili dnevni limit; inače broji pokušaj.
     *
     * @throws AiRateLimitedException
     */
    public function assertAllowed(int|string $organizationId, int|string|null $userId): void
    {
        $daily = $this->dailyLimit();
        if ($daily > 0 && $this->today((int) $organizationId)['requests'] >= $daily) {
            throw new AiRateLimitedException('daily');
        }

        $perUser = max(0, (int) config('ai.note_draft.rate_limit_per_user_per_minute', 0));
        $perOrg = max(0, (int) config('ai.note_draft.rate_limit_per_practice_per_minute', 0));
        $userKey = 'ai-note:u:'.$organizationId.':'.($userId ?? 'none');
        $orgKey = 'ai-note:o:'.$organizationId;

        foreach ([[$userKey, $perUser], [$orgKey, $perOrg]] as [$key, $max]) {
            if ($max > 0 && RateLimiter::tooManyAttempts($key, $max)) {
                throw new AiRateLimitedException('minute', RateLimiter::availableIn($key));
            }
        }
        foreach ([[$userKey, $perUser], [$orgKey, $perOrg]] as [$key, $max]) {
            if ($max > 0) {
                RateLimiter::hit($key, 60);
            }
        }
    }

    /** @param  'generated'|'rejected'|'failed'  $outcome */
    public function record(int|string $organizationId, string $outcome, int $inputChars, int $outputChars, ?int $inputTokens = null, ?int $outputTokens = null): void
    {
        $day = CarbonImmutable::now('UTC')->toDateString();
        $now = now();
        $in = $inputTokens ?? (int) ceil($inputChars / 4);
        $out = $outputTokens ?? (int) ceil($outputChars / 4);

        DB::statement(
            'INSERT INTO ai_usage_daily (organization_id, day, requests, generated, rejected, failed, input_chars, output_chars, input_tokens, output_tokens, created_at, updated_at)
             VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (organization_id, day) DO UPDATE SET
               requests = ai_usage_daily.requests + 1, generated = ai_usage_daily.generated + EXCLUDED.generated,
               rejected = ai_usage_daily.rejected + EXCLUDED.rejected, failed = ai_usage_daily.failed + EXCLUDED.failed,
               input_chars = ai_usage_daily.input_chars + EXCLUDED.input_chars, output_chars = ai_usage_daily.output_chars + EXCLUDED.output_chars,
               input_tokens = ai_usage_daily.input_tokens + EXCLUDED.input_tokens, output_tokens = ai_usage_daily.output_tokens + EXCLUDED.output_tokens,
               updated_at = EXCLUDED.updated_at',
            [(int) $organizationId, $day, $outcome === 'generated' ? 1 : 0, $outcome === 'rejected' ? 1 : 0, $outcome === 'failed' ? 1 : 0, $inputChars, $outputChars, $in, $out, $now, $now],
        );
    }

    /** @return array{requests: int, generated: int, rejected: int, failed: int, input_tokens: int, output_tokens: int} brojači za UTC dan */
    public function today(int $organizationId): array
    {
        return $this->forDay($organizationId, CarbonImmutable::now('UTC')->toDateString());
    }

    /** @return array{requests: int, generated: int, rejected: int, failed: int, input_tokens: int, output_tokens: int} */
    public function forDay(int $organizationId, string $day): array
    {
        $row = DB::table('ai_usage_daily')->where('organization_id', $organizationId)->where('day', $day)->first();

        return [
            'requests' => (int) ($row->requests ?? 0), 'generated' => (int) ($row->generated ?? 0), 'rejected' => (int) ($row->rejected ?? 0),
            'failed' => (int) ($row->failed ?? 0), 'input_tokens' => (int) ($row->input_tokens ?? 0), 'output_tokens' => (int) ($row->output_tokens ?? 0),
        ];
    }

    /** @return array{requests: int, input_tokens: int, output_tokens: int, cost: ?float} zbir tekućeg UTC mjeseca; `cost` samo ako je cijena u konfiguraciji */
    public function month(int $organizationId): array
    {
        $from = CarbonImmutable::now('UTC')->startOfMonth()->toDateString();
        $row = DB::table('ai_usage_daily')->where('organization_id', $organizationId)->where('day', '>=', $from)
            ->selectRaw('COALESCE(SUM(requests),0) as r, COALESCE(SUM(input_tokens),0) as i, COALESCE(SUM(output_tokens),0) as o')->first();
        $in = (int) ($row->i ?? 0);
        $out = (int) ($row->o ?? 0);
        $price = config('ai.note_draft.cost_per_million_tokens');

        return [
            'requests' => (int) ($row->r ?? 0), 'input_tokens' => $in, 'output_tokens' => $out,
            'cost' => is_numeric($price) ? round((($in + $out) / 1_000_000) * (float) $price, 4) : null,
        ];
    }
}
