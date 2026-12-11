<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Middleware\RequireStaffMfa;
use App\Http\Middleware\RestrictWarehouseOnlyRole;
use App\Support\Brand\Brand;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PracticePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->id('practice')
            ->path('practice')
            ->login()
            ->registration(false)
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->discoverResources(in: app_path('Filament/Practice/Resources'), for: 'App\\Filament\\Practice\\Resources')
            ->discoverPages(in: app_path('Filament/Practice/Pages'), for: 'App\\Filament\\Practice\\Pages')
            ->discoverWidgets(in: app_path('Filament/Practice/Widgets'), for: 'App\\Filament\\Practice\\Widgets')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([])
            ->navigationGroups([
                NavigationGroup::make('Klinika')
                    ->collapsed(false),
                NavigationGroup::make('Preventivna zaštita')
                    ->collapsed(false),
                NavigationGroup::make('Raspored i hitna pomoć')
                    ->collapsed(false),
                NavigationGroup::make('Vlasnici i pacijenti')
                    ->collapsed(false),
                NavigationGroup::make('Resursi i dostupnost')
                    ->collapsed(false),
                NavigationGroup::make('Naplata i inventar')
                    ->collapsed(false),
                NavigationGroup::make('Direktorijum i marketplace')
                    ->collapsed(false),
                NavigationGroup::make('Dokumenti i komunikacija')
                    ->collapsed(false),
            ])
            ->navigationItems([])
            ->middleware([
                'web',
            ])
            ->authMiddleware([
                Authenticate::class,
                RequireStaffMfa::class,
                EnsureTenantContext::class,
                EnsureOrganizationAccess::class,
                RestrictWarehouseOnlyRole::class,
            ]);

        return Brand::apply($panel, Brand::NAME);
    }
}
