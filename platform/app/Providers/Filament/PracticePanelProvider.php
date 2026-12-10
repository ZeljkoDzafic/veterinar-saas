<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureTenantContext;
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
                    ->icon('heroicon-o-stethoscope')
                    ->collapsed(false),
                NavigationGroup::make('Preventivna zaštita')
                    ->icon('heroicon-o-shield-check')
                    ->collapsed(false),
                NavigationGroup::make('Raspored i hitna pomoć')
                    ->icon('heroicon-o-calendar-days')
                    ->collapsed(false),
                NavigationGroup::make('Vlasnici i pacijenti')
                    ->icon('heroicon-o-users')
                    ->collapsed(false),
                NavigationGroup::make('Resursi i dostupnost')
                    ->icon('heroicon-o-building-office-2')
                    ->collapsed(false),
                NavigationGroup::make('Naplata i inventar')
                    ->icon('heroicon-o-currency-dollar')
                    ->collapsed(false),
                NavigationGroup::make('Direktorijum i marketplace')
                    ->icon('heroicon-o-shopping-bag')
                    ->collapsed(false),
                NavigationGroup::make('Dokumenti i komunikacija')
                    ->icon('heroicon-o-document-text')
                    ->collapsed(false),
            ])
            ->navigationItems([])
            ->middleware([
                'web',
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureTenantContext::class,
                EnsureOrganizationAccess::class,
            ]);

        return Brand::apply($panel, Brand::NAME);
    }
}
