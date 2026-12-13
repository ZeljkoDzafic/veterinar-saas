<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\EmergencyCaseResource\Pages\CreateEmergencyCase;
use App\Filament\Practice\Resources\EmergencyCaseResource\Pages\EditEmergencyCase;
use App\Filament\Practice\Resources\EmergencyCaseResource\Pages\ListEmergencyCases;
use App\Filament\Practice\Resources\EmergencyCaseResource\Pages\ViewEmergencyCase;
use App\Filament\Support\TranslatedResource;
use App\Models\EmergencyCase;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmergencyCaseResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = EmergencyCase::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string|\UnitEnum|null $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Poziv')
                ->schema([
                    Select::make('animal_id')
                        ->label('Životinja (ako poznata)')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Select::make('owner_id')
                        ->label('Vlasnik (ako poznat)')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    TextInput::make('caller_name')
                        ->label('Ime zovućeg'),
                    TextInput::make('caller_phone')
                        ->label('Telefon zovućeg')
                        ->tel(),
                ])->columns(2),

            Section::make('Opis i trijaža')
                ->schema([
                    Textarea::make('description')
                        ->label('Opis situacije')
                        ->rows(4)
                        ->required(),
                    KeyValue::make('triage_result')
                        ->label('Rezultat trijaže (AI)')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
                    Select::make('triage_urgency')
                        ->label('Hitnost')
                        ->options([
                            'emergency' => 'Hitno (emergency)',
                            'urgent' => 'Naglo (urgent)',
                            'soon' => 'Uskoro (soon)',
                            'routine' => 'Rutinsko (routine)',
                        ]),
                    TextInput::make('recommended_specialty')
                        ->label('Preporučena specijalnost'),
                ])->columns(2),

            Section::make('Rutiranje')
                ->schema([
                    Select::make('routed_to_organization_id')
                        ->label('Preusmjereno u ordinaciju')
                        ->relationship('routedToOrganization', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('routed_to_practitioner_id')
                        ->label('Preusmjereno veterinaru')
                        ->relationship('routedToPractitioner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Select::make('accepted_by')
                        ->label('Prihvatio/la')
                        ->relationship('acceptor', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                ])->columns(3),

            Section::make('Vremenska oznake i status')
                ->schema([
                    DateTimePicker::make('received_at')
                        ->label('Primljeno')
                        ->required()
                        ->default(now()),
                    DateTimePicker::make('triaged_at')
                        ->label('Trižirano'),
                    DateTimePicker::make('routed_at')
                        ->label('Preusmjereno'),
                    DateTimePicker::make('accepted_at')
                        ->label('Prihvaćeno'),
                    DateTimePicker::make('arrived_at')
                        ->label('Stiglo'),
                    Select::make('status')
                        ->options([
                            'received' => 'Primljeno',
                            'triaged' => 'Trižirano',
                            'routed' => 'Preusmjereno',
                            'accepted' => 'Prihvaćeno',
                            'arrived' => 'Stiglo',
                            'in_treatment' => 'U liječenju',
                            'completed' => 'Završeno',
                            'referred' => 'Preusmjereno dalje',
                            'cancelled' => 'Otkazano',
                        ])
                        ->default('received'),
                ])->columns(2),

            Section::make('Ishod')
                ->schema([
                    Textarea::make('outcome')
                        ->label('Ishod')
                        ->rows(4),
                    KeyValue::make('metadata')
                        ->label('Metapodaci')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('received_at')
                    ->label('Primljeno')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->placeholder('Nepoznata')
                    ->toggleable(),
                TextColumn::make('caller_name')
                    ->label('Zovući')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('triage_urgency')
                    ->label('Hitnost')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'emergency' => 'danger',
                        'urgent' => 'warning',
                        'soon' => 'info',
                        'routine' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'emergency' => 'EMERGENCY',
                        'urgent' => 'URGENT',
                        'soon' => 'SOON',
                        'routine' => 'ROUTINE',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'received' => 'gray',
                        'triaged' => 'info',
                        'routed' => 'primary',
                        'accepted' => 'success',
                        'arrived' => 'success',
                        'in_treatment' => 'warning',
                        'completed' => 'success',
                        'referred' => 'gray',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'received' => 'Primljeno',
                        'triaged' => 'Trižirano',
                        'routed' => 'Preusmjereno',
                        'accepted' => 'Prihvaćeno',
                        'arrived' => 'Stiglo',
                        'in_treatment' => 'U liječenju',
                        'completed' => 'Završeno',
                        'referred' => 'Preusmjereno',
                        'cancelled' => 'Otkazano',
                        default => $state,
                    }),
                TextColumn::make('routedToOrganization.name')
                    ->label('Preusmjereno u')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('triage_urgency')
                    ->options([
                        'emergency' => 'Emergency',
                        'urgent' => 'Urgent',
                        'soon' => 'Soon',
                        'routine' => 'Routine',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'received' => 'Primljeno',
                        'triaged' => 'Trižirano',
                        'routed' => 'Preusmjereno',
                        'accepted' => 'Prihvaćeno',
                        'arrived' => 'Stiglo',
                        'in_treatment' => 'U liječenju',
                        'completed' => 'Završeno',
                        'referred' => 'Preusmjereno',
                        'cancelled' => 'Otkazano',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('accept')
                    ->label('Prihvati')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (EmergencyCase $record) => in_array($record->status, ['received', 'triaged', 'routed']))
                    ->action(fn (EmergencyCase $record) => $record->accept(auth()->user())),
                Action::make('arrived')
                    ->label('Stiglo')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('primary')
                    ->visible(fn (EmergencyCase $record) => $record->status === 'accepted')
                    ->action(fn (EmergencyCase $record) => $record->markArrived()),
                Action::make('complete')
                    ->label('Završi')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (EmergencyCase $record) => in_array($record->status, ['arrived', 'in_treatment']))
                    ->schema([
                        Textarea::make('outcome')
                            ->label('Ishod')
                            ->required()
                            ->rows(4),
                    ])
                    ->action(fn (EmergencyCase $record, array $data) => $record->complete($data['outcome'])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('received_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmergencyCases::route('/'),
            'create' => CreateEmergencyCase::route('/create'),
            'view' => ViewEmergencyCase::route('/{record}'),
            'edit' => EditEmergencyCase::route('/{record}/edit'),
        ];
    }
}
