<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\RequireStaffMfa;
use App\Support\Brand\Brand;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->id('platform')
            ->path('platform')
            ->login()
            ->registration(false)
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->discoverResources(in: app_path('Filament/Platform/Resources'), for: 'App\\Filament\\Platform\\Resources')
            ->discoverPages(in: app_path('Filament/Platform/Pages'), for: 'App\\Filament\\Platform\\Pages')
            ->discoverWidgets(in: app_path('Filament/Platform/Widgets'), for: 'App\\Filament\\Platform\\Widgets')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([])
            ->navigationGroups([
                NavigationGroup::make('Administracija platforme')
                    ->collapsed(false),
                NavigationGroup::make('Organizacije i korisnici')
                    ->collapsed(false),
                NavigationGroup::make('Globalni katalog')
                    ->collapsed(false),
                NavigationGroup::make('Marketplace i direktorijum')
                    ->collapsed(false),
                NavigationGroup::make('Naplata i usklađenost')
                    ->collapsed(false),
                NavigationGroup::make('Audit i nadzor')
                    ->collapsed(false),
            ])
            ->navigationItems([])
            ->middleware([
                'web',
            ])
            ->authMiddleware([
                Authenticate::class,
                RequireStaffMfa::class,
                EnsurePlatformAdmin::class,
            ]);

        return Brand::apply($panel, Brand::NAME.' Platform');
    }
}
