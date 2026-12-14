<?php

namespace App\Support\Brand;

use Filament\FontProviders\LocalFontProvider;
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

    /** Warm, green-tinted neutral ramp so surfaces, borders and text sit in the brand palette in both modes. @return array<int, string> */
    public static function neutral(): array
    {
        return [
            50 => '#FAF7F1', 100 => '#F3EEE4', 200 => '#E4DDCE', 300 => '#CFC7B5', 400 => '#98A39A',
            500 => '#6B7A70', 600 => '#53625A', 700 => '#3C4A41', 800 => '#1D3A2D', 900 => '#122E23', 950 => '#0B1D16',
        ];
    }

    /** Line-art silhouette type for a species code (falls back to the dog). */
    public static function silhouette(?string $speciesCode): string
    {
        $code = strtolower((string) $speciesCode);

        return match (true) {
            str_contains($code, 'cat'), str_contains($code, 'feline') => 'cat',
            str_contains($code, 'cow'), str_contains($code, 'cattle'), str_contains($code, 'bovine') => 'cow',
            str_contains($code, 'horse'), str_contains($code, 'equine') => 'horse',
            str_contains($code, 'sheep'), str_contains($code, 'goat'), str_contains($code, 'ovine') => 'sheep',
            str_contains($code, 'hen'), str_contains($code, 'chicken'), str_contains($code, 'poultry'), str_contains($code, 'avian') => 'hen',
            default => 'dog',
        };
    }

    public static function apply(Panel $panel, string $name): Panel
    {
        return $panel
            ->brandName($name)
            ->brandLogo(fn () => view('brand.logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('brand/favicon.svg'))
            ->font('Figtree', url: asset('brand/brand.css'), provider: LocalFontProvider::class)
            ->darkMode()
            ->colors([
                'primary' => self::forest(),
                'warning' => self::orange(),
                'gray' => self::neutral(),
                'danger' => Color::Rose,
                'success' => Color::Emerald,
                'info' => Color::Sky,
                'purple' => Color::Purple,
                'pink' => Color::Pink,
                'teal' => Color::Teal,
                'orange' => Color::Orange,
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render('@include("brand.head")'))
            // Produkcija bez odobrenih pravnih tekstova: vidljivo upozorenje (docs/LEGAL.md).
            ->renderHook(PanelsRenderHook::CONTENT_START, fn () => (app()->environment('production') && ! config('legal.reviewed'))
                ? Blade::render('<div role="alert" data-legal-admin-warning style="margin:0 0 1rem;padding:.75rem 1rem;border:2px solid #E8742B;border-radius:.5rem;background:#FFF4E5;color:#3A2A12;font-weight:600">{{ __("legal.admin_warning") }}</div>')
                : '');
    }
}
