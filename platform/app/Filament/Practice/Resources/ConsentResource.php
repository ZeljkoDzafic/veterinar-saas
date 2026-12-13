<?php

namespace App\Filament\Practice\Resources;

use App\Filament\Practice\Resources\ConsentResource\Pages\CreateConsent;
use App\Filament\Practice\Resources\ConsentResource\Pages\EditConsent;
use App\Filament\Practice\Resources\ConsentResource\Pages\ListConsents;
use App\Filament\Practice\Resources\ConsentResource\Pages\ViewConsent;
use App\Filament\Support\TranslatedResource;
use App\Models\Consent;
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

class ConsentResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Consent::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Klinika';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Select::make('animal_id')
                        ->label('Životinja (opcionalno)')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Select::make('purpose')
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
                    Select::make('status')
                        ->options([
                            'active' => 'Aktivan',
                            'revoked' => 'Povučen',
                            'expired' => 'Istekao',
                        ])
                        ->default('active'),
                    DateTimePicker::make('granted_at')
                        ->label('Datum davanja')
                        ->required()
                        ->default(now()),
                    DateTimePicker::make('expires_at')
                        ->label('Ističe'),
                ])->columns(2),

            Section::make('Opseg i primaoci')
                ->schema([
                    KeyValue::make('scope')
                        ->label('Opseg')
                        ->keyLabel('Tip zapisa')
                        ->valueLabel('Raspon datuma / Sve'),
                    KeyValue::make('granted_to')
                        ->label('Dozvoljeno organizacijama/osoblju')
                        ->keyLabel('Organizacija/Osoba')
                        ->valueLabel('Uloga'),
                    TextInput::make('consent_form_version')
                        ->label('Verzija obrasca pristanka'),
                    TextInput::make('signature_hash')
                        ->label('Hash potpisa')
                        ->placeholder('Generira se automatski'),
                ])->columns(2),

            Section::make('Napomene')
                ->schema([
                    Textarea::make('revocation_reason')
                        ->label('Razlog povlačenja')
                        ->rows(3),
                    KeyValue::make('metadata')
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
                TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Consent $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->placeholder('Sve životinje')
                    ->toggleable(),
                TextColumn::make('purpose')
                    ->label('Namjena')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'clinical_record' => 'primary',
                        'vaccinations' => 'success',
                        'medications' => 'info',
                        'lab_results' => 'warning',
                        'billing' => 'gray',
                        'marketing' => 'purple',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'clinical_record' => 'Klinički zapis',
                        'vaccinations' => 'Vakcinacije',
                        'medications' => 'Lijekovi',
                        'lab_results' => 'Lab. nalazi',
                        'billing' => 'Naplata',
                        'marketing' => 'Marketing',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'active' => 'success',
                        'revoked' => 'danger',
                        'expired' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivan',
                        'revoked' => 'Povučen',
                        'expired' => 'Istekao',
                        default => $state,
                    }),
                TextColumn::make('granted_at')
                    ->label('Dato')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Ističe')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Nema isteka')
                    ->color(fn (Consent $record) => $record->expires_at !== null && $record->expires_at->isPast() ? 'danger' : 'primary'),
            ])
            ->filters([
                SelectFilter::make('purpose')
                    ->options([
                        'clinical_record' => 'Klinički zapis',
                        'vaccinations' => 'Vakcinacije',
                        'medications' => 'Lijekovi',
                        'lab_results' => 'Lab. nalazi',
                        'billing' => 'Naplata',
                        'marketing' => 'Marketing',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivan',
                        'revoked' => 'Povučen',
                        'expired' => 'Istekao',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('revoke')
                    ->label('Povuci')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Consent $record) => $record->status === 'active')
                    ->schema([
                        Textarea::make('revocation_reason')
                            ->label('Razlog povlačenja')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn (Consent $record, array $data) => $record->revoke(auth()->user(), $data['revocation_reason'])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('granted_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConsents::route('/'),
            'create' => CreateConsent::route('/create'),
            'view' => ViewConsent::route('/{record}'),
            'edit' => EditConsent::route('/{record}/edit'),
        ];
    }
}
