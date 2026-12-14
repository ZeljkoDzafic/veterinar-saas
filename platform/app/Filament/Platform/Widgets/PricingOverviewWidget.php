<?php

namespace App\Filament\Platform\Widgets;

use App\Models\User;
use App\Support\Pricing\PricingCatalog;
use App\Support\Tenancy\SystemContext;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Samo čitanje: cjenovnik (plan, cijena iz config/pricing.php, broj organizacija na planu). Ništa se ne mijenja ovdje;
 * cijene se mijenjaju isključivo u config/pricing.php. Plan organizacije bez `plan_code` računa se kao zadani plan.
 */
class PricingOverviewWidget extends Widget
{
    protected string $view = 'filament.platform.widgets.pricing-overview';

    protected static bool $isLazy = false;

    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole('platform_admin');
    }

    /** @return array{rows: list<array<string, mixed>>, currency: string} */
    public function getData(): array
    {
        $catalog = app(PricingCatalog::class);
        $default = (string) config('plans.default', '');

        /** @var array<string, int> $counts */
        $counts = SystemContext::run(function (): array {
            $rows = DB::table('organizations')->whereNull('deleted_at')
                ->selectRaw("coalesce(plan_code, '') as code, count(*) as n")->groupBy('code')->get();
            $out = [];
            foreach ($rows as $row) {
                $out[(string) $row->code] = (int) $row->n;
            }

            return $out;
        });

        $rows = [];
        foreach ($catalog->plans() as $plan) {
            $code = $plan['plan_code'];
            $rows[] = [
                'name' => $catalog->planName($code),
                'plan_code' => $code,
                'prices' => collect($plan['prices'])->map(fn (?int $p, string $c) => $p === null ? null : $catalog->money($c, $p))->all(),
                'organizations' => ($counts[$code] ?? 0) + ($code === $default ? ($counts[''] ?? 0) : 0),
            ];
        }

        return ['rows' => $rows, 'currency' => $catalog->currency()];
    }
}
