<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\EmergencyCaseResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\EmergencyCase;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EmergencyCaseResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = EmergencyCase::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Poziv')
                ->schema([
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja (ako poznata)')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Forms\Components\Select::make('owner_id')
                        ->label('Vlasnik (ako poznat)')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\TextInput::make('caller_name')
                        ->label('Ime zovućeg'),
                    Forms\Components\TextInput::make('caller_phone')
                        ->label('Telefon zovućeg')
                        ->tel(),
                ])->columns(2),

            Forms\Components\Section::make('Opis i trijaža')
                ->schema([
                    Forms\Components\Textarea::make('description')
                        ->label('Opis situacije')
                        ->rows(4)
                        ->required(),
                    Forms\Components\KeyValue::make('triage_result')
                        ->label('Rezultat trijaže (AI)')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
                    Forms\Components\Select::make('triage_urgency')
                        ->label('Hitnost')
                        ->options([
                            'emergency' => 'Hitno (emergency)',
                            'urgent' => 'Naglo (urgent)',
                            'soon' => 'Uskoro (soon)',
                            'routine' => 'Rutinsko (routine)',
                        ]),
                    Forms\Components\TextInput::make('recommended_specialty')
                        ->label('Preporučena specijalnost'),
                ])->columns(2),

            Forms\Components\Section::make('Rutiranje')
                ->schema([
                    Forms\Components\Select::make('routed_to_organization_id')
                        ->label('Preusmjereno u ordinaciju')
                        ->relationship('routedToOrganization', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('routed_to_practitioner_id')
                        ->label('Preusmjereno veterinaru')
                        ->relationship('routedToPractitioner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\Select::make('accepted_by')
                        ->label('Prihvatio/la')
                        ->relationship('acceptor', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                ])->columns(3),

            Forms\Components\Section::make('Vremenska oznake i status')
                ->schema([
                    Forms\Components\DateTimePicker::make('received_at')
                        ->label('Primljeno')
                        ->required()
                        ->default(now()),
                    Forms\Components\DateTimePicker::make('triaged_at')
                        ->label('Trižirano'),
                    Forms\Components\DateTimePicker::make('routed_at')
                        ->label('Preusmjereno'),
                    Forms\Components\DateTimePicker::make('accepted_at')
                        ->label('Prihvaćeno'),
                    Forms\Components\DateTimePicker::make('arrived_at')
                        ->label('Stiglo'),
                    Forms\Components\Select::make('status')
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

            Forms\Components\Section::make('Ishod')
                ->schema([
                    Forms\Components\Textarea::make('outcome')
                        ->label('Ishod')
                        ->rows(4),
                    Forms\Components\KeyValue::make('metadata')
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
                Tables\Columns\TextColumn::make('received_at')
                    ->label('Primljeno')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->placeholder('Nepoznata')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('caller_name')
                    ->label('Zovući')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('triage_urgency')
                    ->label('Hitnost')
                    ->colors([
                        'danger' => 'emergency',
                        'warning' => 'urgent',
                        'info' => 'soon',
                        'success' => 'routine',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'emergency' => 'EMERGENCY',
                        'urgent' => 'URGENT',
                        'soon' => 'SOON',
                        'routine' => 'ROUTINE',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'received',
                        'info' => 'triaged',
                        'primary' => 'routed',
                        'success' => 'accepted',
                        'success' => 'arrived',
                        'warning' => 'in_treatment',
                        'success' => 'completed',
                        'secondary' => 'referred',
                        'danger' => 'cancelled',
                    ])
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
                Tables\Columns\TextColumn::make('routedToOrganization.name')
                    ->label('Preusmjereno u')
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('triage_urgency')
                    ->options([
                        'emergency' => 'Emergency',
                        'urgent' => 'Urgent',
                        'soon' => 'Soon',
                        'routine' => 'Routine',
                    ]),
                Tables\Filters\SelectFilter::make('status')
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
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('accept')
                    ->label('Prihvati')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (EmergencyCase $record) => in_array($record->status, ['received', 'triaged', 'routed']))
                    ->action(fn (EmergencyCase $record) => $record->accept(auth()->user())),
                Tables\Actions\Action::make('arrived')
                    ->label('Stiglo')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('primary')
                    ->visible(fn (EmergencyCase $record) => $record->status === 'accepted')
                    ->action(fn (EmergencyCase $record) => $record->markArrived()),
                Tables\Actions\Action::make('complete')
                    ->label('Završi')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (EmergencyCase $record) => in_array($record->status, ['arrived', 'in_treatment']))
                    ->form([
                        Forms\Components\Textarea::make('outcome')
                            ->label('Ishod')
                            ->required()
                            ->rows(4),
                    ])
                    ->action(fn (EmergencyCase $record, array $data) => $record->complete($data['outcome'])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('received_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmergencyCases::route('/'),
            'create' => Pages\CreateEmergencyCase::route('/create'),
            'view' => Pages\ViewEmergencyCase::route('/{record}'),
            'edit' => Pages\EditEmergencyCase::route('/{record}/edit'),
        ];
    }
}
