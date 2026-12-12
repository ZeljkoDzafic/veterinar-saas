<?php

namespace App\Filament\Practice\Resources\FarmResource\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Models\HerdHealthEvent;
use Filament\Forms;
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

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $schema->components([
            Select::make('event_type')->label($t('event_type'))
                ->options(collect(HerdHealthEvent::TYPES)->mapWithKeys(fn ($k) => [$k => $t('type_'.$k)])->all())->required(),
            TextInput::make('title')->label($t('title'))->required()->maxLength(255),
            TextInput::make('product_name')->label($t('product'))->maxLength(255),
            DateTimePicker::make('performed_at')->label($t('performed_at'))->default(now())->required(),
            DatePicker::make('next_due_at')->label($t('next_due_at')),
            Select::make('farm_herd_id')->label($t('herd'))
                ->options(fn () => $this->getOwnerRecord()->herds()->pluck('name', 'id')),
            Select::make('herd_animal_id')->label($t('ear_tag'))
                ->options(fn () => $this->getOwnerRecord()->herdAnimals()->pluck('ear_tag', 'id'))->searchable(),
            Select::make('withdrawal_confirmation_id')->label($t('withdrawal'))
                ->options(fn () => $this->getOwnerRecord()->withdrawalConfirmations()->orderByDesc('administered_at')->get()->mapWithKeys(fn ($w) => [$w->id => ($w->product_name ?? $w->product_key).' '.$w->administered_at->format('d.m.Y')])),
            Textarea::make('notes')->label($t('report'))->columnSpanFull(),
            Toggle::make('owner_visible')->label($t('owner_visible'))->default(true),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $k) => __('owner_portal.filament.'.$k);

        return $table
            ->columns([
                TextColumn::make('performed_at')->label($t('performed_at'))->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('event_type')->label($t('event_type'))->badge()
                    ->formatStateUsing(fn (string $state) => $t('type_'.$state)),
                TextColumn::make('title')->label($t('title'))->searchable(),
                TextColumn::make('next_due_at')->label($t('next_due_at'))->date('d.m.Y'),
                IconColumn::make('owner_visible')->label($t('owner_visible'))->boolean(),
            ])
            ->defaultSort('performed_at', 'desc')
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['performed_by' => auth()->id(), 'performed_by_name' => auth()->user()?->getFullName()]),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
