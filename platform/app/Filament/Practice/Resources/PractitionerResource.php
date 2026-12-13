<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Scheduling\CalendarFeed;
use App\Filament\Practice\Resources\PractitionerResource\Pages\CreatePractitioner;
use App\Filament\Practice\Resources\PractitionerResource\Pages\EditPractitioner;
use App\Filament\Practice\Resources\PractitionerResource\Pages\ListPractitioners;
use App\Filament\Practice\Resources\PractitionerResource\Pages\ViewPractitioner;
use App\Filament\Support\TranslatedResource;
use App\Models\Practitioner;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PractitionerResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Practitioner::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Resursi i dostupnost';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osobne informacije')
                ->schema([
                    Select::make('user_id')
                        ->label('Korisnički račun')
                        ->relationship('user', 'email')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    TextInput::make('first_name')
                        ->label('Ime')
                        ->required(),
                    TextInput::make('last_name')
                        ->label('Prezime')
                        ->required(),
                    TextInput::make('title')
                        ->label('Titula')
                        ->placeholder('dr., mr., prof.'),
                    TextInput::make('license_number')
                        ->label('Broj licence'),
                    Select::make('license_status')
                        ->options([
                            'pending' => 'Na čekanju',
                            'verified' => 'Verificirana',
                            'rejected' => 'Odbijena',
                            'expired' => 'Istekla',
                            'suspended' => 'Suspendovana',
                        ])
                        ->default('pending'),
                    TextInput::make('license_jurisdiction')
                        ->label('Jurisdikcija licence')
                        ->maxLength(10),
                ])->columns(2),

            Section::make('Uloga i specijalnosti')
                ->schema([
                    Select::make('provider_role')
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
                    KeyValue::make('specialties')
                        ->label('Specijalnosti')
                        ->keyLabel('Specijalnost')
                        ->valueLabel('Detalji'),
                    KeyValue::make('languages')
                        ->label('Jezici')
                        ->keyLabel('Jezik')
                        ->valueLabel('Razina')
                        ->default(['bs' => 'native', 'sr' => 'fluent']),
                ])->columns(2),

            Section::make('Kontakt')
                ->schema([
                    TextInput::make('phone')
                        ->label('Telefon')
                        ->tel(),
                    TextInput::make('email')
                        ->label('Email')
                        ->email(),
                    FileUpload::make('avatar')
                        ->label('Avatar')
                        ->image()
                        ->directory('practitioners/avatars'),
                ])->columns(3),

            Section::make('Status i dostupnost')
                ->schema([
                    Toggle::make('is_active')
                        ->label('Aktivan')
                        ->default(true),
                    Toggle::make('accepts_emergency')
                        ->label('Prihvata hitne slučajeve')
                        ->default(false),
                    DatePicker::make('hired_at')
                        ->label('Datum zaposlenja'),
                    DatePicker::make('left_at')
                        ->label('Datum odlaska'),
                ])->columns(2),

            Section::make('Postavke')
                ->schema([
                    KeyValue::make('settings')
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
                ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->imageSize(40),
                TextColumn::make('full_name')
                    ->label('Ime i prezime')
                    ->getStateUsing(fn (Practitioner $record) => $record->getFullName())
                    ->searchable(['first_name', 'last_name'])
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('provider_role')
                    ->label('Uloga')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'vet' => 'primary',
                        'vet_technician' => 'info',
                        'surgeon' => 'warning',
                        'anesthesiologist' => 'danger',
                        'specialist' => 'success',
                        'reception' => 'gray',
                        'manager' => 'purple',
                        default => 'gray',
                    })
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
                TextColumn::make('license_number')
                    ->label('Licenca')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('license_status')
                    ->label('Status licence')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'pending' => 'warning',
                        'verified' => 'success',
                        'rejected' => 'danger',
                        'expired' => 'gray',
                        'suspended' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
                        default => $state,
                    }),
                IconColumn::make('is_active')
                    ->label('Aktivan')
                    ->boolean(),
                IconColumn::make('accepts_emergency')
                    ->label('Hitne')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger'),
            ])
            ->filters([
                SelectFilter::make('provider_role')
                    ->options([
                        'vet' => 'Veterinar',
                        'vet_technician' => 'Vet. tehničar',
                        'surgeon' => 'Kirurg',
                        'anesthesiologist' => 'Anesteziolog',
                        'specialist' => 'Specijalista',
                        'reception' => 'Recepcija',
                        'manager' => 'Menadžer',
                    ]),
                SelectFilter::make('license_status')
                    ->options([
                        'pending' => 'Na čekanju',
                        'verified' => 'Verificirana',
                        'rejected' => 'Odbijena',
                        'expired' => 'Istekla',
                        'suspended' => 'Suspendovana',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('calendarFeed')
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
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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
            'index' => ListPractitioners::route('/'),
            'create' => CreatePractitioner::route('/create'),
            'view' => ViewPractitioner::route('/{record}'),
            'edit' => EditPractitioner::route('/{record}/edit'),
        ];
    }
}
