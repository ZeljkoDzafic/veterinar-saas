<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureTenantContext;
use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PracticePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('practice')
            ->path('practice')
            ->login()
            ->registration(false)
            ->passwordReset()
            ->emailVerification()
            ->profile()
            ->brandName(fn () => app('tenant')?->name ?? 'Veterinar-SAAS Practice')
            ->colors([
                'primary' => [
                    50 => '#eff6ff',
                    100 => '#dbeafe',
                    200 => '#bfdbfe',
                    300 => '#93c5fd',
                    400 => '#60a5fa',
                    500 => '#3b82f6',
                    600 => '#2563eb',
                    700 => '#1d4ed8',
                    800 => '#1e40af',
                    900 => '#1e3a8a',
                ],
            ])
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
    }
}
