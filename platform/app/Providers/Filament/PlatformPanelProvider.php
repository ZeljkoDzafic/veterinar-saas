<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsurePlatformAdmin;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('platform')
            ->path('platform')
            ->login()
            ->registration(false)
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->brandName('Veterinar-SAAS Platform')
            ->colors([
                'primary' => [
                    50 => '#f0fdf4',
                    100 => '#dcfce7',
                    200 => '#bbf7d0',
                    300 => '#86efac',
                    400 => '#4ade80',
                    500 => '#22c55e',
                    600 => '#16a34a',
                    700 => '#15803d',
                    800 => '#166534',
                    900 => '#14532d',
                ],
            ])
            ->discoverResources(in: app_path('Filament/Platform/Resources'), for: 'App\\Filament\\Platform\\Resources')
            ->discoverPages(in: app_path('Filament/Platform/Pages'), for: 'App\\Filament\\Platform\\Pages')
            ->discoverWidgets(in: app_path('Filament/Platform/Widgets'), for: 'App\\Filament\\Platform\\Widgets')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([])
            ->navigationGroups([
                NavigationGroup::make('Administracija platforme')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(false),
                NavigationGroup::make('Organizacije i korisnici')
                    ->icon('heroicon-o-users')
                    ->collapsed(false),
                NavigationGroup::make('Globalni katalog')
                    ->icon('heroicon-o-book-open')
                    ->collapsed(false),
                NavigationGroup::make('Marketplace i direktorijum')
                    ->icon('heroicon-o-shopping-bag')
                    ->collapsed(false),
                NavigationGroup::make('Naplata i usklađenost')
                    ->icon('heroicon-o-currency-dollar')
                    ->collapsed(false),
                NavigationGroup::make('Audit i nadzor')
                    ->icon('heroicon-o-shield-check')
                    ->collapsed(false),
            ])
            ->navigationItems([])
            ->middleware([
                'web',
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsurePlatformAdmin::class,
            ]);
    }
}
