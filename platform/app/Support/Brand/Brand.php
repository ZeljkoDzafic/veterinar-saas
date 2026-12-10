<?php

namespace App\Support\Brand;

use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

/**
 * Moj Veterinar visual identity: forest green + warm sand, orange accent,
 * rounded friendly shapes. Deliberately different from the sibling products.
 */
class Brand
{
    public const NAME = 'Moj Veterinar';

    /** Core palette (hex). Pairs are checked for WCAG AA in tests/Feature/BrandTest. */
    public const PALETTE = [
        'forest' => '#1F4D3A',
        'forest_deep' => '#122E23',
        'sand' => '#F3E9D7',
        'cream' => '#FBF7F0',
        'ink' => '#1C2A23',
        'orange' => '#B84E12',
        'orange_soft' => '#E8873F',
    ];

    /** @return array<int, string> */
    public static function forest(): array
    {
        return [
            50 => '#EEF6F1', 100 => '#D6EADF', 200 => '#AED4C0', 300 => '#7FB89B', 400 => '#4F9876',
            500 => '#2F7A58', 600 => '#236248', 700 => '#1F4D3A', 800 => '#183D2E', 900 => '#122E23', 950 => '#0B1D16',
        ];
    }

    /** @return array<int, string> */
    public static function orange(): array
    {
        return [
            50 => '#FFF5EC', 100 => '#FFE7D1', 200 => '#FFCBA0', 300 => '#F7A86A', 400 => '#E8873F',
            500 => '#D3691F', 600 => '#B84E12', 700 => '#963D10', 800 => '#753113', 900 => '#5E2A13', 950 => '#34140A',
        ];
    }

    public static function apply(Panel $panel, string $name): Panel
    {
        return $panel
            ->brandName($name)
            ->brandLogo(fn () => view('brand.logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('brand/favicon.svg'))
            ->font('Figtree')
            ->darkMode()
            ->colors([
                'primary' => self::forest(),
                'warning' => self::orange(),
                'gray' => Color::Stone,
                'danger' => Color::Rose,
                'success' => Color::Emerald,
                'info' => Color::Sky,
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render('@include("brand.head")'));
    }
}
