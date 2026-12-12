<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ConsentResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Consent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ConsentResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Consent::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja (opcionalno)')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Forms\Components\Select::make('purpose')
                        ->label('Namjena')
                        ->options([
                            'clinical_record' => 'Klinički zapis',
                            'vaccinations' => 'Vakcinacije',
                            'medications' => 'Lijekovi',
                            'lab_results' => 'Lab. nalazi',
                            'billing' => 'Naplata',
                            'marketing' => 'Marketing',
                        ])
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options([
                            'active' => 'Aktivan',
                            'revoked' => 'Povučen',
                            'expired' => 'Istekao',
                        ])
                        ->default('active'),
                    Forms\Components\DateTimePicker::make('granted_at')
                        ->label('Datum davanja')
                        ->required()
                        ->default(now()),
                    Forms\Components\DateTimePicker::make('expires_at')
                        ->label('Ističe'),
                ])->columns(2),

            Forms\Components\Section::make('Opseg i primaoci')
                ->schema([
                    Forms\Components\KeyValue::make('scope')
                        ->label('Opseg')
                        ->keyLabel('Tip zapisa')
                        ->valueLabel('Raspon datuma / Sve'),
                    Forms\Components\KeyValue::make('granted_to')
                        ->label('Dozvoljeno organizacijama/osoblju')
                        ->keyLabel('Organizacija/Osoba')
                        ->valueLabel('Uloga'),
                    Forms\Components\TextInput::make('consent_form_version')
                        ->label('Verzija obrasca pristanka'),
                    Forms\Components\TextInput::make('signature_hash')
                        ->label('Hash potpisa')
                        ->placeholder('Generira se automatski'),
                ])->columns(2),

            Forms\Components\Section::make('Napomene')
                ->schema([
                    Forms\Components\Textarea::make('revocation_reason')
                        ->label('Razlog povlačenja')
                        ->rows(3),
                    Forms\Components\KeyValue::make('metadata')
                        ->label('Metapodaci')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Consent $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->placeholder('Sve životinje')
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('purpose')
                    ->label('Namjena')
                    ->colors([
                        'primary' => 'clinical_record',
                        'success' => 'vaccinations',
                        'info' => 'medications',
                        'warning' => 'lab_results',
                        'gray' => 'billing',
                        'purple' => 'marketing',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'clinical_record' => 'Klinički zapis',
                        'vaccinations' => 'Vakcinacije',
                        'medications' => 'Lijekovi',
                        'lab_results' => 'Lab. nalazi',
                        'billing' => 'Naplata',
                        'marketing' => 'Marketing',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'danger' => 'revoked',
                        'gray' => 'expired',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivan',
                        'revoked' => 'Povučen',
                        'expired' => 'Istekao',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('granted_at')
                    ->label('Dato')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Ističe')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Nema isteka')
                    ->color(fn (Consent $record) => $record->expires_at && $record->expires_at->isPast() ? 'danger' : 'primary'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('purpose')
                    ->options([
                        'clinical_record' => 'Klinički zapis',
                        'vaccinations' => 'Vakcinacije',
                        'medications' => 'Lijekovi',
                        'lab_results' => 'Lab. nalazi',
                        'billing' => 'Naplata',
                        'marketing' => 'Marketing',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivan',
                        'revoked' => 'Povučen',
                        'expired' => 'Istekao',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('revoke')
                    ->label('Povuci')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Consent $record) => $record->status === 'active')
                    ->form([
                        Forms\Components\Textarea::make('revocation_reason')
                            ->label('Razlog povlačenja')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn (Consent $record, array $data) => $record->revoke(auth()->user(), $data['revocation_reason'])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('granted_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConsents::route('/'),
            'create' => Pages\CreateConsent::route('/create'),
            'view' => Pages\ViewConsent::route('/{record}'),
            'edit' => Pages\EditConsent::route('/{record}/edit'),
        ];
    }
}
