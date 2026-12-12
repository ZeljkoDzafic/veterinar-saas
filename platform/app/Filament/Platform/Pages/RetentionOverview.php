<?php

namespace App\Filament\Platform\Pages;

use App\Domain\Documents\RetentionReport;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Pregled retention stanja dokumenata po ambulanti za platformskog administratora (samo brojevi i
 * nazivi ambulanti, bez sadržaja). Samo čitanje: označavanje radi `documents:retention-review`
 * (dry-run dok RETENTION_APPLY nije uključen), a fizičko uklanjanje je ručan, odobren proces.
 * Rokovi po državi su NEPOTVRĐENI.
 */
class RetentionOverview extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static string | \UnitEnum | null $navigationGroup = 'Naplata i usklađenost';

    protected string $view = 'filament.platform.pages.retention-overview';

    protected static ?string $slug = 'retention';

    public static function getNavigationLabel(): string
    {
        return __('retention.title');
    }

    public function getTitle(): string
    {
        return __('retention.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole('platform_admin');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'rows' => app(RetentionReport::class)->rows(),
            'applying' => (bool) config('retention.apply'),
        ];
    }
}
