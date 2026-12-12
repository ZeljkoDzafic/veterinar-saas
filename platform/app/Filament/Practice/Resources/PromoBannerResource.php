<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\PromoBannerResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\PromoBanner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Promo baneri ambulante za mobilnu aplikaciju: admin unosi, API vraća samo aktivne (spec 006). */
class PromoBannerResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = PromoBanner::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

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

    public static function form(Form $form): Form
    {
        $t = fn (string $k) => __('mobile.banners.'.$k);
        // Samo https: link/slika se vraćaju mobilnom klijentu, pa se nesigurne šeme (javascript:, data:) odbijaju.
        $https = ['regex:#^https://#i'];

        return $form->schema([
            Forms\Components\TextInput::make('title')->label($t('title'))->required()->maxLength(160),
            Forms\Components\Textarea::make('body')->label($t('body'))->rows(3)->maxLength(1000)->columnSpanFull(),
            Forms\Components\TextInput::make('image_url')->label($t('image_url'))->url()->rules($https)->maxLength(500),
            Forms\Components\TextInput::make('link_url')->label($t('link_url'))->url()->rules($https)->maxLength(500),
            Forms\Components\Select::make('service_id')->label($t('service'))->relationship('service', 'name')->searchable()->preload(),
            Forms\Components\DateTimePicker::make('starts_at')->label($t('starts_at')),
            Forms\Components\DateTimePicker::make('ends_at')->label($t('ends_at'))->after('starts_at'),
            Forms\Components\TextInput::make('sort_order')->label($t('sort_order'))->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->label($t('is_active'))->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('mobile.banners.'.$k);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label($t('title'))->searchable(),
                Tables\Columns\IconColumn::make('is_active')->label($t('is_active'))->boolean(),
                Tables\Columns\TextColumn::make('starts_at')->label($t('starts_at'))->dateTime('d.m.Y H:i'),
                Tables\Columns\TextColumn::make('ends_at')->label($t('ends_at'))->dateTime('d.m.Y H:i'),
                Tables\Columns\TextColumn::make('sort_order')->label($t('sort_order'))->sortable(),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPromoBanners::route('/'),
            'create' => Pages\CreatePromoBanner::route('/create'),
            'edit' => Pages\EditPromoBanner::route('/{record}/edit'),
        ];
    }
}
