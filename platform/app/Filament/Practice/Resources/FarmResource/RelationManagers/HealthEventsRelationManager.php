<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use App\Models\HerdHealthEvent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HealthEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'healthEvents';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('owner_portal.filament.health_events');
    }

    public function form(Form $form): Form
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $form->schema([
            Forms\Components\Select::make('event_type')->label($t('event_type'))
                ->options(collect(HerdHealthEvent::TYPES)->mapWithKeys(fn ($k) => [$k => $t('type_'.$k)])->all())->required(),
            Forms\Components\TextInput::make('title')->label($t('title'))->required()->maxLength(255),
            Forms\Components\TextInput::make('product_name')->label($t('product'))->maxLength(255),
            Forms\Components\DateTimePicker::make('performed_at')->label($t('performed_at'))->default(now())->required(),
            Forms\Components\DatePicker::make('next_due_at')->label($t('next_due_at')),
            Forms\Components\Select::make('farm_herd_id')->label($t('herd'))
                ->options(fn () => $this->getOwnerRecord()->herds()->pluck('name', 'id')),
            Forms\Components\Select::make('herd_animal_id')->label($t('ear_tag'))
                ->options(fn () => $this->getOwnerRecord()->herdAnimals()->pluck('ear_tag', 'id'))->searchable(),
            Forms\Components\Select::make('withdrawal_confirmation_id')->label($t('withdrawal'))
                ->options(fn () => $this->getOwnerRecord()->withdrawalConfirmations()->orderByDesc('administered_at')->get()->mapWithKeys(fn ($w) => [$w->id => ($w->product_name ?? $w->product_key).' '.$w->administered_at->format('d.m.Y')])),
            Forms\Components\Textarea::make('notes')->label($t('report'))->columnSpanFull(),
            Forms\Components\Toggle::make('owner_visible')->label($t('owner_visible'))->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('performed_at')->label($t('performed_at'))->dateTime('d.m.Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('event_type')->label($t('event_type'))->badge()
                    ->formatStateUsing(fn (string $state) => $t('type_'.$state)),
                Tables\Columns\TextColumn::make('title')->label($t('title'))->searchable(),
                Tables\Columns\TextColumn::make('next_due_at')->label($t('next_due_at'))->date('d.m.Y'),
                Tables\Columns\IconColumn::make('owner_visible')->label($t('owner_visible'))->boolean(),
            ])
            ->defaultSort('performed_at', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()->mutateFormDataUsing(fn (array $data) => $data + ['performed_by' => auth()->id(), 'performed_by_name' => auth()->user()?->getFullName()]),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
