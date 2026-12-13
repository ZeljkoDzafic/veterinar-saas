<?php

namespace App\Filament\Practice\Resources\OwnerPackages\Pages;

use App\Domain\Billing\Packages\PackageException;
use App\Domain\Billing\Packages\PackageService;
use App\Filament\Practice\Resources\OwnerPackages\OwnerPackageResource;
use App\Models\Owner;
use App\Models\ServicePackage;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListOwnerPackages extends ListRecords
{
    protected static string $resource = OwnerPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sell')->label(__('packages.actions.sell'))->icon('heroicon-o-plus-circle')
                ->modalDescription(__('packages.actions.sell_help'))
                ->schema([
                    Select::make('owner_id')->label(__('packages.owner'))->required()->searchable()->native(false)
                        ->getSearchResultsUsing(fn (string $search) => Owner::query()->where(fn ($q) => $q->where('last_name', 'ilike', '%'.addcslashes($search, '%_\\').'%')->orWhere('first_name', 'ilike', '%'.addcslashes($search, '%_\\').'%'))
                            ->limit(20)->get()->mapWithKeys(fn (Owner $o) => [$o->id => $o->first_name.' '.$o->last_name])->all())
                        ->getOptionLabelUsing(fn ($value) => ($o = Owner::query()->find($value)) ? $o->first_name.' '.$o->last_name : null),
                    Select::make('package_id')->label(__('packages.catalog.singular'))->required()->native(false)
                        ->options(fn () => ServicePackage::query()->where('is_active', true)->whereNotNull('price')->orderBy('name')->pluck('name', 'id')->all()),
                ])
                ->action(function (array $data): void {
                    try {
                        app(PackageService::class)->sell(Owner::query()->findOrFail($data['owner_id']), ServicePackage::query()->findOrFail($data['package_id']), auth()->id());
                        Notification::make()->success()->title(__('packages.saved'))->send();
                    } catch (PackageException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
        ];
    }
}
