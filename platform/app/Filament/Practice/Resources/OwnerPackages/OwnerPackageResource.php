<?php

namespace App\Filament\Practice\Resources\OwnerPackages;

use App\Domain\Billing\Packages\PackageException;
use App\Domain\Billing\Packages\PackageService;
use App\Filament\Practice\Resources\OwnerPackages\Pages\ListOwnerPackages;
use App\Filament\Support\DepositsPackagesAccess;
use App\Models\OwnerPackage;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * E-02: kupljeni paketi vlasnika. Prodaja (zaglavlje), potvrda uplate i povrat po pravilu. Stanje mijenja isključivo
 * `PackageService`; povrat novca je ručni korak (ekran samo evidentira iznos po pravilu).
 */
class OwnerPackageResource extends Resource
{
    use DepositsPackagesAccess;

    protected static ?string $model = OwnerPackage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|\UnitEnum|null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 32;

    public static function getNavigationLabel(): string
    {
        return __('packages.nav');
    }

    public static function getModelLabel(): string
    {
        return __('packages.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('packages.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('packages.'.$k);
        $run = function (callable $fn): void {
            try {
                $fn();
                Notification::make()->success()->title(__('packages.saved'))->send();
            } catch (PackageException $e) {
                Notification::make()->danger()->title($e->getMessage())->send();
            }
        };

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('owner'))
            ->columns([
                TextColumn::make('name')->label($t('name'))->searchable(),
                TextColumn::make('owner.last_name')->label($t('owner'))->formatStateUsing(fn ($state, OwnerPackage $r) => trim((string) data_get($r, 'owner.first_name', '').' '.(string) data_get($r, 'owner.last_name', ''))),
                TextColumn::make('sessions_used')->label($t('sessions'))->formatStateUsing(fn ($state, OwnerPackage $r) => $r->sessions_used.' / '.$r->sessions_total),
                TextColumn::make('status')->label($t('status'))->badge()->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success', 'pending_payment' => 'warning', 'expired', 'exhausted', 'refunded', 'cancelled' => 'gray', default => 'gray',
                    }),
                TextColumn::make('expires_at')->label($t('expires'))->dateTime('d.m.Y.')->placeholder('-'),
                TextColumn::make('price_paid')->label($t('price'))->formatStateUsing(fn ($state, OwnerPackage $r) => $state === null ? '-' : number_format((float) $state, 2, ',', '.').' '.$r->currency),
            ])
            ->filters([SelectFilter::make('status')->label($t('status'))->options(collect(OwnerPackage::STATUSES)->mapWithKeys(fn (string $s) => [$s => $t('statuses.'.$s)])->all())])
            ->recordActions([
                Action::make('confirmPayment')->label($t('actions.confirm_payment'))->icon('heroicon-o-check')->color('success')
                    ->visible(fn (OwnerPackage $r) => $r->status === OwnerPackage::PENDING_PAYMENT)
                    ->schema([Select::make('method')->label($t('method'))->options(['cash' => $t('methods.cash'), 'card' => $t('methods.card'), 'bank_transfer' => $t('methods.bank_transfer'), 'other' => $t('methods.other')])->required()->native(false)])
                    ->action(function (array $data, OwnerPackage $r) use ($run) {
                        $user = auth()->user();
                        if ($user instanceof User) {
                            $run(fn () => app(PackageService::class)->confirmPayment($r, (string) $data['method'], $user));
                        }
                    }),
                Action::make('refund')->label($t('actions.refund'))->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (OwnerPackage $r) => $r->status === OwnerPackage::ACTIVE && app(PackageService::class)->refundableAmount($r) !== null)
                    ->requiresConfirmation()
                    ->modalDescription(fn (OwnerPackage $r) => __('packages.actions.refund_help', ['amount' => app(PackageService::class)->refundableAmount($r).' '.$r->currency]))
                    ->action(fn (OwnerPackage $r) => $run(fn () => app(PackageService::class)->refund($r, auth()->id()))),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListOwnerPackages::route('/')];
    }
}
