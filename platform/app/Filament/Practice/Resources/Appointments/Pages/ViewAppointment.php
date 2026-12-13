<?php

namespace App\Filament\Practice\Resources\Appointments\Pages;

use App\Domain\Billing\DepositsPackagesFeature;
use App\Domain\Billing\Packages\PackageException;
use App\Domain\Billing\Packages\PackageService;
use App\Filament\Practice\Resources\Appointments\AppointmentResource;
use App\Filament\Practice\Support\ReassignPractitionerAction;
use App\Models\Appointment;
use App\Models\OwnerPackage;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewAppointment extends ViewRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ReassignPractitionerAction::make(),
            // E-02: iskoristi seansu paketa vlasnika za ovaj termin (samo uz uključenu funkciju i postojeći upotrebljiv paket).
            Action::make('redeemPackage')->label(__('packages.actions.redeem'))->icon('heroicon-o-ticket')
                ->visible(function (): bool {
                    $appointment = $this->getRecord();

                    return $appointment instanceof Appointment
                        && app(DepositsPackagesFeature::class)->enabledFor($appointment->organization_id)
                        && $appointment->owner !== null
                        && app(PackageService::class)->usableFor($appointment->owner, (int) $appointment->service_id) !== [];
                })
                ->schema(function (): array {
                    $appointment = $this->getRecord();
                    $options = $appointment instanceof Appointment && $appointment->owner !== null
                        ? collect(app(PackageService::class)->usableFor($appointment->owner, (int) $appointment->service_id))
                            ->mapWithKeys(fn (OwnerPackage $p) => [$p->id => $p->name.' ('.$p->sessionsLeft().')'])->all()
                        : [];

                    return [Select::make('package_id')->label(__('packages.actions.redeem_pick'))->options($options)->required()->native(false)];
                })
                ->action(function (array $data): void {
                    $appointment = $this->getRecord();
                    try {
                        if ($appointment instanceof Appointment) {
                            app(PackageService::class)->redeem(OwnerPackage::query()->findOrFail($data['package_id']), $appointment, auth()->id());
                            Notification::make()->success()->title(__('packages.saved'))->send();
                        }
                    } catch (PackageException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
        ];
    }
}
