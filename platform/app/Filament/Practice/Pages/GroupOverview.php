<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Groups\GroupOverviewService;
use App\Domain\Groups\GroupUserLimit;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\User;
use App\Support\Authorization\PanelAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;

/**
 * Pregled grupacije za centralu: agregati po apotekama i ambulantama (termini po statusu, aktivni
 * veterinari, skladista, serije kojima istice rok). Nema pristupa kartonima ni licnim podacima.
 */
class GroupOverview extends Page
{
    use HidesWarehouseNavigation;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string | \UnitEnum | null $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.practice.pages.group-overview';

    protected static ?string $slug = 'group';

    public ?string $from = null;

    public ?string $to = null;

    public static function getNavigationLabel(): string
    {
        return __('groups.overview.nav');
    }

    public function getTitle(): string
    {
        return __('groups.overview.title');
    }

    public static function canAccess(): bool
    {
        return PanelAccess::allows('group.overview');
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->endOfMonth()->toDateString();
    }

    /** @return array{used: int, limit: int} broj korisnika grupacije prema ograničenju (TG-10) */
    public function userUsage(): array
    {
        $headquarters = app(TenantContext::class)->getTenant();
        abort_unless($headquarters !== null, 403);
        $limit = app(GroupUserLimit::class);

        return ['used' => $limit->usedBy($headquarters), 'limit' => $limit->limit()];
    }

    /** @return list<array<string, mixed>> */
    public function units(): array
    {
        $user = auth()->user();
        $headquarters = app(TenantContext::class)->getTenant();
        abort_unless($user instanceof User && $headquarters !== null, 403);

        return app(GroupOverviewService::class)->overview(
            $user,
            $headquarters,
            CarbonImmutable::parse($this->from ?: now()->startOfMonth())->startOfDay(),
            CarbonImmutable::parse($this->to ?: now()->endOfMonth())->endOfDay(),
        );
    }
}
