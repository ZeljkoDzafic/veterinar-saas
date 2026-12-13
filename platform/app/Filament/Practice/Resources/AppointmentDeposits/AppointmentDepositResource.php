<?php

namespace App\Filament\Practice\Resources\AppointmentDeposits;

use App\Domain\Billing\Deposits\DepositException;
use App\Domain\Billing\Deposits\DepositService;
use App\Filament\Practice\Resources\AppointmentDeposits\Pages\ListAppointmentDeposits;
use App\Filament\Support\DepositsPackagesAccess;
use App\Models\AppointmentDeposit;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * E-02: depoziti za termine. Osoblje evidentira uplatu na recepciji, potvrđuje ručni povrat, zadržava depozit ili ga
 * prebacuje na račun. Stanje mijenja isključivo `DepositService`. Nema kreiranja ni brisanja iz ovog ekrana.
 */
class AppointmentDepositResource extends Resource
{
    use DepositsPackagesAccess;

    protected static ?string $model = AppointmentDeposit::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 30;

    public static function getNavigationLabel(): string
    {
        return __('deposits.nav');
    }

    public static function getModelLabel(): string
    {
        return __('deposits.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('deposits.plural');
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
        $t = fn (string $k) => __('deposits.'.$k);
        $run = function (callable $fn): void {
            try {
                $fn();
                Notification::make()->success()->title(__('deposits.saved'))->send();
            } catch (DepositException $e) {
                Notification::make()->danger()->title($e->getMessage())->send();
            }
        };

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['appointment', 'owner']))
            ->columns([
                TextColumn::make('appointment.starts_at')->label($t('appointment'))->dateTime('d.m.Y. H:i')->sortable(),
                TextColumn::make('owner.last_name')->label($t('owner'))->formatStateUsing(fn ($state, AppointmentDeposit $r) => trim((string) data_get($r, 'owner.first_name', '').' '.(string) data_get($r, 'owner.last_name', ''))),
                TextColumn::make('amount')->label($t('amount'))->formatStateUsing(fn ($state, AppointmentDeposit $r) => number_format((float) $state, 2, ',', '.').' '.$r->currency),
                TextColumn::make('status')->label($t('status'))->badge()->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'paid', 'applied' => 'success', 'pending', 'refund_pending' => 'warning', 'forfeited', 'expired' => 'danger', default => 'gray',
                    }),
                TextColumn::make('due_at')->label($t('due'))->dateTime('d.m.Y. H:i')->sortable(),
                TextColumn::make('resolution')->label($t('resolution'))->formatStateUsing(fn (?string $state) => $state === null ? '-' : (trans()->has('deposits.resolutions.'.$state) ? $t('resolutions.'.$state) : $state))->toggleable(),
            ])
            ->filters([SelectFilter::make('status')->label($t('status'))->options(collect(AppointmentDeposit::STATUSES)->mapWithKeys(fn (string $s) => [$s => $t('statuses.'.$s)])->all())])
            ->recordActions([
                Action::make('markPaid')->label($t('actions.mark_paid'))->icon('heroicon-o-check')->color('success')
                    ->visible(fn (AppointmentDeposit $r) => $r->status === AppointmentDeposit::PENDING)
                    ->schema([
                        Select::make('method')->label($t('method'))->options(['cash' => $t('methods.cash'), 'card' => $t('methods.card'), 'bank_transfer' => $t('methods.bank_transfer'), 'other' => $t('methods.other')])->required()->native(false),
                        TextInput::make('reference')->label($t('reference'))->maxLength(120),
                    ])
                    ->action(fn (array $data, AppointmentDeposit $r) => $run(fn () => app(DepositService::class)->markPaid($r, (string) $data['method'], $data['reference'] ?? null, auth()->id()))),
                Action::make('refund')->label($t('actions.refund'))->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (AppointmentDeposit $r) => $r->status === AppointmentDeposit::PAID)->requiresConfirmation()
                    ->action(fn (AppointmentDeposit $r) => $run(fn () => app(DepositService::class)->refund($r, 'manual', auth()->id()))),
                Action::make('confirmRefund')->label($t('actions.confirm_refund'))->icon('heroicon-o-check-circle')
                    ->visible(fn (AppointmentDeposit $r) => $r->status === AppointmentDeposit::REFUND_PENDING)->requiresConfirmation()->modalDescription($t('actions.confirm_refund_help'))
                    ->action(fn (AppointmentDeposit $r) => $run(fn () => app(DepositService::class)->confirmManualRefund($r, auth()->id()))),
                Action::make('forfeit')->label($t('actions.forfeit'))->icon('heroicon-o-hand-raised')->color('danger')
                    ->visible(fn (AppointmentDeposit $r) => $r->status === AppointmentDeposit::PAID)->requiresConfirmation()
                    ->action(fn (AppointmentDeposit $r) => $run(fn () => app(DepositService::class)->forfeit($r, 'manual', auth()->id()))),
                Action::make('applyToInvoice')->label($t('actions.apply'))->icon('heroicon-o-document-check')
                    ->visible(fn (AppointmentDeposit $r) => $r->status === AppointmentDeposit::PAID)
                    ->modalDescription($t('actions.apply_help'))
                    ->schema(fn (AppointmentDeposit $r) => [
                        Select::make('invoice_id')->label($t('invoice'))->required()->native(false)
                            ->options(fn () => Invoice::query()->where('owner_id', $r->owner_id)->where('currency', $r->currency)->whereNotIn('status', ['cancelled', 'refunded', 'paid'])
                                ->orderByDesc('id')->limit(50)->get()->mapWithKeys(fn (Invoice $i) => [$i->id => $i->invoice_number.' ('.number_format($i->getBalance(), 2, ',', '.').' '.$i->currency.')'])->all()),
                    ])
                    ->action(fn (array $data, AppointmentDeposit $r) => $run(fn () => app(DepositService::class)->applyToInvoice($r, Invoice::query()->findOrFail($data['invoice_id']), auth()->id()))),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListAppointmentDeposits::route('/')];
    }
}
