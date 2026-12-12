<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Scheduling\CalendarFeed;
use App\Filament\Practice\Resources\PractitionerResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Practitioner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PractitionerResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Practitioner::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Resursi i dostupnost';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osobne informacije')
                ->schema([
                    Forms\Components\Select::make('user_id')
                        ->label('Korisnički račun')
                        ->relationship('user', 'email')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\TextInput::make('first_name')
                        ->label('Ime')
                        ->required(),
                    Forms\Components\TextInput::make('last_name')
                        ->label('Prezime')
                        ->required(),
                    Forms\Components\TextInput::make('title')
                        ->label('Titula')
                        ->placeholder('dr., mr., prof.'),
                    Forms\Components\TextInput::make('license_number')
                        ->label('Broj licence'),
                    Forms\Components\Select::make('license_status')
                        ->options([
                            'pending' => 'Na čekanju',
                            'verified' => 'Verificirana',
                            'rejected' => 'Odbijena',
                            'expired' => 'Istekla',
                            'suspended' => 'Suspendovana',
                        ])
                        ->default('pending'),
                    Forms\Components\TextInput::make('license_jurisdiction')
                        ->label('Jurisdikcija licence')
                        ->maxLength(10),
                ])->columns(2),

            Forms\Components\Section::make('Uloga i specijalnosti')
                ->schema([
                    Forms\Components\Select::make('provider_role')
                        ->options([
                            'vet' => 'Veterinar',
                            'vet_technician' => 'Veterinarski tehničar',
                            'surgeon' => 'Kirurg',
                            'anesthesiologist' => 'Anesteziolog',
                            'specialist' => 'Specijalista',
                            'reception' => 'Recepcija',
                            'manager' => 'Menadžer',
                        ])
                        ->required(),
                    Forms\Components\KeyValue::make('specialties')
                        ->label('Specijalnosti')
                        ->keyLabel('Specijalnost')
                        ->valueLabel('Detalji'),
                    Forms\Components\KeyValue::make('languages')
                        ->label('Jezici')
                        ->keyLabel('Jezik')
                        ->valueLabel('Razina')
                        ->default(['bs' => 'native', 'sr' => 'fluent']),
                ])->columns(2),

            Forms\Components\Section::make('Kontakt')
                ->schema([
                    Forms\Components\TextInput::make('phone')
                        ->label('Telefon')
                        ->tel(),
                    Forms\Components\TextInput::make('email')
                        ->label('Email')
                        ->email(),
                    Forms\Components\FileUpload::make('avatar')
                        ->label('Avatar')
                        ->image()
                        ->directory('practitioners/avatars'),
                ])->columns(3),

            Forms\Components\Section::make('Status i dostupnost')
                ->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                    Forms\Components\Toggle::make('accepts_emergency')
                        ->label('Prihvata hitne slučajeve')
                        ->default(false),
                    Forms\Components\DatePicker::make('hired_at')
                        ->label('Datum zaposlenja'),
                    Forms\Components\DatePicker::make('left_at')
                        ->label('Datum odlaska'),
                ])->columns(2),

            Forms\Components\Section::make('Postavke')
                ->schema([
                    Forms\Components\KeyValue::make('settings')
                        ->label('Postavke')
                        ->keyLabel('Ključ')
                        ->valueLabel('Vrijednost')
                        ->default(['calendar_color' => '#3b82f6', 'notification_prefs' => []]),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->size(40),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Ime i prezime')
                    ->getStateUsing(fn (Practitioner $record) => $record->getFullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\BadgeColumn::make('provider_role')
                    ->label('Uloga')
                    ->colors([
                        'primary' => 'vet',
                        'info' => 'vet_technician',
                        'warning' => 'surgeon',
                        'danger' => 'anesthesiologist',
                        'success' => 'specialist',
                        'gray' => 'reception',
                        'purple' => 'manager',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'vet' => 'Veterinar',
                        'vet_technician' => 'Vet. tehničar',
                        'surgeon' => 'Kirurg',
                        'anesthesiologist' => 'Anesteziolog',
                        'specialist' => 'Specijalista',
                        'reception' => 'Recepcija',
                        'manager' => 'Menadžer',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('license_number')
                    ->label('Licenca')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\BadgeColumn::make('license_status')
                    ->label('Status licence')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'verified',
                        'danger' => 'rejected',
                        'gray' => 'expired',
                        'secondary' => 'suspended',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                Tables\Columns\IconColumn::make('accepts_emergency')
                    ->label('Hitne')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('provider_role')
                    ->options([
                        'vet' => 'Veterinar',
                        'vet_technician' => 'Vet. tehničar',
                        'surgeon' => 'Kirurg',
                        'anesthesiologist' => 'Anesteziolog',
                        'specialist' => 'Specijalista',
                        'reception' => 'Recepcija',
                        'manager' => 'Menadžer',
                    ]),
                Tables\Filters\SelectFilter::make('license_status')
                    ->options([
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('calendarFeed')
                    ->label('Kalendar (ICS link)')
                    ->icon('heroicon-o-calendar-days')
                    ->requiresConfirmation()
                    ->modalDescription('Pravi se NOVI link; prethodni prestaje da radi. Link se prikazuje samo jednom i ne smije se dijeliti (daje uvid u termine).')
                    ->action(function (Practitioner $record): void {
                        $token = app(CalendarFeed::class)->rotate($record);
                        Notification::make()->title('ICS link kalendara')
                            ->body(url('/api/calendar/'.$token.'.ics'))->persistent()->success()->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_name');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPractitioners::route('/'),
            'create' => Pages\CreatePractitioner::route('/create'),
            'view' => Pages\ViewPractitioner::route('/{record}'),
            'edit' => Pages\EditPractitioner::route('/{record}/edit'),
        ];
    }
}
