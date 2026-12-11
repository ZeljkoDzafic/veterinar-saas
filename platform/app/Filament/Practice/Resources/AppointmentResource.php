<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Scheduling\AppointmentStatuses;
use App\Filament\Practice\Resources\AppointmentResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class AppointmentResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Appointment::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 1;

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
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->first_name} {$record->last_name}")
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Forms\Set $set) => $set('animal_id', null)),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->options(fn (Forms\Get $get) => Animal::query()
                            ->when($get('owner_id'), fn ($q, $ownerId) => $q->where('owner_id', $ownerId))
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn ($a) => [$a->id => $a->name.' ('.($a->owner?->getFullName() ?? '-').')'])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('service_id')
                        ->label('Usluga')
                        ->relationship('service', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options(AppointmentStatuses::labels())
                        ->default('requested'),
                    Forms\Components\Select::make('booking_mode')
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

            Forms\Components\Section::make('Vrijeme i resursi')
                ->schema([
                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Početak')
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                            $duration = (int) ($get('duration_minutes') ?: 30);
                            if ($state) {
                                try {
                                    $set('ends_at', Carbon::parse($state)->addMinutes($duration)->format('Y-m-d H:i:s'));
                                } catch (\Throwable $e) {
                                }
                            }
                        }),
                    Forms\Components\TextInput::make('duration_minutes')
                        ->label('Trajanje (min)')
                        ->numeric()
                        ->default(30)
                        ->minValue(5)
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, $state) {
                            $start = $get('starts_at');
                            if ($start && $state) {
                                try {
                                    $set('ends_at', Carbon::parse($start)->addMinutes((int) $state)->format('Y-m-d H:i:s'));
                                } catch (\Throwable $e) {
                                }
                            }
                        }),
                    Forms\Components\DateTimePicker::make('ends_at')
                        ->label('Kraj')
                        ->required(),
                    Forms\Components\Select::make('practitioner_id')
                        ->label('Veterinar')
                        ->relationship('practitioner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName()),
                    Forms\Components\Select::make('anesthesiologist_id')
                        ->label('Anesteziolog')
                        ->options(fn () => Practitioner::where('provider_role', 'anesthesiologist')
                            ->where('is_active', true)
                            ->get()
                            ->mapWithKeys(fn (Practitioner $p) => [$p->id => $p->getFullName()]))
                        ->searchable()
                        ->helperText('Obavezan za kirurške usluge; mora biti druga osoba od kirurga.'),
                    Forms\Components\Select::make('room_id')
                        ->label('Prostorija')
                        ->relationship('room', 'name')
                        ->searchable()
                        ->preload(),
                ])->columns(3),

            Forms\Components\Section::make('Detalji')
                ->schema([
                    Forms\Components\Textarea::make('reason')
                        ->label('Razlog')
                        ->rows(3),
                    Forms\Components\KeyValue::make('triage')
                        ->label('Trijaža')
                        ->keyLabel('Polje')
                        ->valueLabel('Vrijednost'),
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
                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Početak')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('animal.owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Appointment $record) => $record->animal?->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('service.name')
                    ->label('Usluga')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'gray' => 'requested',
                        'warning' => ['held', 'cancelled_justified', 'slot_exceeded'],
                        'primary' => 'confirmed',
                        'info' => ['checked_in', 'in_progress'],
                        'success' => 'completed',
                        'danger' => ['cancelled', 'cancelled_by_vet'],
                        'secondary' => 'no_show',
                    ])
                    ->formatStateUsing(fn (string $state): string => AppointmentStatuses::label($state)),
                Tables\Columns\TextColumn::make('practitioner')
                    ->label('Veterinar')
                    ->getStateUsing(fn (Appointment $record) => $record->practitioner?->getFullName() ?? '—')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('room.name')
                    ->label('Prostorija')
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(AppointmentStatuses::labels()),
                Tables\Filters\SelectFilter::make('booking_mode')
                    ->options([
                        'direct' => 'Direktno',
                        'indirect' => 'Preko recepcije',
                        'staff_only' => 'Samo osoblje',
                        'emergency' => 'Hitni',
                        'surgery' => 'Kirurgija',
                        'hospitalization' => 'Hospitalizacija',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('confirm')
                    ->label('Potvrdi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Appointment $record) => $record->status === 'requested')
                    ->action(fn (Appointment $record) => $record->confirm(auth()->user())),
                Tables\Actions\Action::make('check_in')
                    ->label('Check-in')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('primary')
                    ->visible(fn (Appointment $record) => $record->status === 'confirmed')
                    ->action(fn (Appointment $record) => $record->checkIn()),
                Tables\Actions\Action::make('cancel_justified')
                    ->label(__('scheduling.actions.cancel_justified'))
                    ->icon('heroicon-o-hand-raised')
                    ->color('warning')
                    ->form([Forms\Components\Textarea::make('reason')->label(__('scheduling.actions.reason'))->required()->maxLength(500)])
                    ->visible(fn (Appointment $record) => $record->canTransitionTo(AppointmentStatuses::CANCELLED_JUSTIFIED) && Gate::allows('appointment.cancel_justified', $record))
                    ->action(fn (Appointment $record, array $data) => $record->cancelJustified(auth()->user(), (string) $data['reason'])),
                Tables\Actions\Action::make('cancel_by_vet')
                    ->label(__('scheduling.actions.cancel_by_vet'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->form([Forms\Components\Textarea::make('reason')->label(__('scheduling.actions.reason'))->required()->maxLength(500)])
                    ->visible(fn (Appointment $record) => $record->canTransitionTo(AppointmentStatuses::CANCELLED_BY_VET) && Gate::allows('appointment.cancel_by_vet', $record))
                    ->action(fn (Appointment $record, array $data) => $record->cancelByVet(auth()->user(), (string) $data['reason'])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppointments::route('/'),
            'create' => Pages\CreateAppointment::route('/create'),
            'view' => Pages\ViewAppointment::route('/{record}'),
            'edit' => Pages\EditAppointment::route('/{record}/edit'),
        ];
    }
}
