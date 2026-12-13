<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Scheduling\AppointmentStatuses;
use App\Filament\Practice\Resources\AppointmentResource\Pages\CreateAppointment;
use App\Filament\Practice\Resources\AppointmentResource\Pages\EditAppointment;
use App\Filament\Practice\Resources\AppointmentResource\Pages\ListAppointments;
use App\Filament\Practice\Resources\AppointmentResource\Pages\ViewAppointment;
use App\Filament\Practice\Support\ReassignPractitionerAction;
use App\Filament\Support\TranslatedResource;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Throwable;

class AppointmentResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Appointment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 1;

    /** TB-15: pending requests are visible at a glance in the navigation. */
    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Appointment::query()->where('status', 'requested')->count();
        } catch (Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('staff_notifications.nav_badge');
    }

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
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->first_name} {$record->last_name}")
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('animal_id', null)),
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->options(fn (Get $get) => Animal::query()
                            ->when($get('owner_id'), fn ($q, $ownerId) => $q->where('owner_id', $ownerId))
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn ($a) => [$a->id => $a->name.' ('.($a->owner?->getFullName() ?? '-').')'])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('service_id')
                        ->label('Usluga')
                        ->relationship('service', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('status')
                        ->options(AppointmentStatuses::labels())
                        ->default('requested'),
                    Select::make('booking_mode')
                        ->label('Način rezervacije')
                        ->options([
                            'direct' => 'Direktno',
                            'indirect' => 'Preko recepcije',
                            'staff_only' => 'Samo osoblje',
                            'emergency' => 'Hitni',
                            'surgery' => 'Kirurgija',
                            'hospitalization' => 'Hospitalizacija',
                        ])
                        ->default('indirect'),
                ])->columns(2),

            Section::make('Vrijeme i resursi')
                ->schema([
                    DateTimePicker::make('starts_at')
                        ->label('Početak')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, Get $get, $state) {
                            $duration = (int) ($get('duration_minutes') ?: 30);
                            if ($state) {
                                try {
                                    $set('ends_at', Carbon::parse($state)->addMinutes($duration)->format('Y-m-d H:i:s'));
                                } catch (Throwable $e) {
                                }
                            }
                        }),
                    TextInput::make('duration_minutes')
                        ->label('Trajanje (min)')
                        ->numeric()
                        ->default(30)
                        ->minValue(5)
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, Get $get, $state) {
                            $start = $get('starts_at');
                            if (filled($start) && filled($state)) {
                                try {
                                    $set('ends_at', Carbon::parse($start)->addMinutes((int) $state)->format('Y-m-d H:i:s'));
                                } catch (Throwable $e) {
                                }
                            }
                        }),
                    DateTimePicker::make('ends_at')
                        ->label('Kraj')
                        ->required(),
                    Select::make('practitioner_id')
                        ->label('Veterinar')
                        ->relationship('practitioner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Select::make('anesthesiologist_id')
                        ->label('Anesteziolog')
                        ->options(fn () => Practitioner::where('provider_role', 'anesthesiologist')
                            ->where('is_active', true)
                            ->get()
                            ->mapWithKeys(fn (Practitioner $p) => [$p->id => $p->getFullName()]))
                        ->searchable()
                        ->helperText('Obavezan za kirurške usluge; mora biti druga osoba od kirurga.'),
                    Select::make('room_id')
                        ->label('Prostorija')
                        ->relationship('room', 'name')
                        ->searchable()
                        ->preload(),
                ])->columns(3),

            Section::make('Detalji')
                ->schema([
                    Textarea::make('reason')
                        ->label('Razlog')
                        ->rows(3),
                    KeyValue::make('triage')
                        ->label('Trijaža')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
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
                TextColumn::make('starts_at')
                    ->label('Početak')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('animal.owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Appointment $record) => $record->animal?->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('service.name')
                    ->label('Usluga')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'held', 'cancelled_justified', 'slot_exceeded' => 'warning',
                        'confirmed' => 'primary',
                        'checked_in', 'in_progress' => 'info',
                        'completed' => 'success',
                        'cancelled', 'cancelled_by_vet' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => AppointmentStatuses::label($state)),
                TextColumn::make('practitioner')
                    ->label('Veterinar')
                    ->getStateUsing(fn (Appointment $record) => $record->practitioner?->getFullName() ?? '—')
                    ->placeholder('—'),
                TextColumn::make('room.name')
                    ->label('Prostorija')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AppointmentStatuses::labels()),
                SelectFilter::make('booking_mode')
                    ->options([
                        'direct' => 'Direktno',
                        'indirect' => 'Preko recepcije',
                        'staff_only' => 'Samo osoblje',
                        'emergency' => 'Hitni',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('confirm')
                    ->label('Potvrdi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Appointment $record) => $record->status === 'requested')
                    ->action(fn (Appointment $record) => $record->confirm(auth()->user())),
                ReassignPractitionerAction::make(),
                Action::make('check_in')
                    ->label('Check-in')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('primary')
                    ->visible(fn (Appointment $record) => $record->status === 'confirmed')
                    ->action(fn (Appointment $record) => $record->checkIn()),
                Action::make('cancel_justified')
                    ->label(__('scheduling.actions.cancel_justified'))
                    ->icon('heroicon-o-hand-raised')
                    ->color('warning')
                    ->schema([Textarea::make('reason')->label(__('scheduling.actions.reason'))->required()->maxLength(500)])
                    ->visible(fn (Appointment $record) => $record->canTransitionTo(AppointmentStatuses::CANCELLED_JUSTIFIED) && Gate::allows('appointment.cancel_justified', $record))
                    ->action(fn (Appointment $record, array $data) => $record->cancelJustified(auth()->user(), (string) $data['reason'])),
                Action::make('cancel_by_vet')
                    ->label(__('scheduling.actions.cancel_by_vet'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([Textarea::make('reason')->label(__('scheduling.actions.reason'))->required()->maxLength(500)])
                    ->visible(fn (Appointment $record) => $record->canTransitionTo(AppointmentStatuses::CANCELLED_BY_VET) && Gate::allows('appointment.cancel_by_vet', $record))
                    ->action(fn (Appointment $record, array $data) => $record->cancelByVet(auth()->user(), (string) $data['reason'])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppointments::route('/'),
            'create' => CreateAppointment::route('/create'),
            'view' => ViewAppointment::route('/{record}'),
            'edit' => EditAppointment::route('/{record}/edit'),
        ];
    }
}
