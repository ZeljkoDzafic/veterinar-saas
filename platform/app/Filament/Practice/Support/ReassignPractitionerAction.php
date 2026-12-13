<?php

namespace App\Filament\Practice\Support;

use App\Domain\Scheduling\Exceptions\BookingConflictException;
use App\Domain\Scheduling\Exceptions\MissingRequiredResourceException;
use App\Models\Appointment;
use App\Models\Practitioner;
use App\Services\SchedulingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use RuntimeException;

/**
 * TB-11: "Prebaci na drugog veterinara". Jedna definicija za tabelu i stranicu termina; promjenu
 * radi SchedulingService::reassignPractitioner (rezervacije resursa, konflikt, audit).
 */
final class ReassignPractitionerAction
{
    /** Statusi iz kojih se termin još smije pomjeriti (isti skup koji dozvoljava pomjeranje u servisu). */
    private const MOVABLE = ['requested', 'held', 'confirmed'];

    public static function make(): Action
    {
        return Action::make('reassign_practitioner')
            ->label(__('scheduling.actions.reassign_practitioner'))
            ->icon('heroicon-o-arrows-right-left')
            ->color('gray')
            ->visible(fn (Appointment $record): bool => in_array($record->status, self::MOVABLE, true))
            ->schema(fn (Appointment $record): array => [
                Select::make('practitioner_id')
                    ->label(__('scheduling.actions.new_practitioner'))
                    ->options(fn (): array => Practitioner::query()
                        ->where('is_active', true)
                        ->when($record->practitioner_id !== null, fn ($q) => $q->whereKeyNot($record->practitioner_id))
                        ->get()
                        ->mapWithKeys(fn (Practitioner $p): array => [$p->id => $p->getFullName()])
                        ->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (Appointment $record, array $data): void {
                try {
                    app(SchedulingService::class)->reassignPractitioner($record, (int) $data['practitioner_id'], auth()->id());
                } catch (BookingConflictException|MissingRequiredResourceException|RuntimeException $e) {
                    Notification::make()->danger()->title(__('scheduling.actions.reassign_failed'))->body($e->getMessage())->send();

                    return;
                }
                Notification::make()->success()->title(__('scheduling.actions.reassigned'))->send();
            });
    }
}
