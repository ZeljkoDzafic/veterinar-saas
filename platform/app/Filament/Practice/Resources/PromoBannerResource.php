<?php

namespace App\Filament\Practice\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Filament\Practice\Resources\PromoBannerResource\Pages\ListPromoBanners;
use App\Filament\Practice\Resources\PromoBannerResource\Pages\CreatePromoBanner;
use App\Filament\Practice\Resources\PromoBannerResource\Pages\EditPromoBanner;
use App\Filament\Practice\Resources\PromoBannerResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\PromoBanner;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Promo baneri ambulante za mobilnu aplikaciju: admin unosi, API vraća samo aktivne (spec 006). */
class PromoBannerResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = PromoBanner::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('mobile.banners.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('mobile.banners.nav');
    }

    public static function getModelLabel(): string
    {
        return __('mobile.banners.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('mobile.banners.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('mobile.banners.'.$k);
        // Samo https: link/slika se vraćaju mobilnom klijentu, pa se nesigurne šeme (javascript:, data:) odbijaju.
        $https = ['regex:#^https://#i'];

        return $schema->components([
            TextInput::make('title')->label($t('title'))->required()->maxLength(160),
            Textarea::make('body')->label($t('body'))->rows(3)->maxLength(1000)->columnSpanFull(),
            TextInput::make('image_url')->label($t('image_url'))->url()->rules($https)->maxLength(500),
            TextInput::make('link_url')->label($t('link_url'))->url()->rules($https)->maxLength(500),
            Select::make('service_id')->label($t('service'))->relationship('service', 'name')->searchable()->preload(),
            DateTimePicker::make('starts_at')->label($t('starts_at')),
            DateTimePicker::make('ends_at')->label($t('ends_at'))->after('starts_at'),
            TextInput::make('sort_order')->label($t('sort_order'))->numeric()->default(0),
            Toggle::make('is_active')->label($t('is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('mobile.banners.'.$k);

        return $table
            ->columns([
                TextColumn::make('title')->label($t('title'))->searchable(),
                IconColumn::make('is_active')->label($t('is_active'))->boolean(),
                TextColumn::make('starts_at')->label($t('starts_at'))->dateTime('d.m.Y H:i'),
                TextColumn::make('ends_at')->label($t('ends_at'))->dateTime('d.m.Y H:i'),
                TextColumn::make('sort_order')->label($t('sort_order'))->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromoBanners::route('/'),
            'create' => CreatePromoBanner::route('/create'),
            'edit' => EditPromoBanner::route('/{record}/edit'),
        ];
    }
}
