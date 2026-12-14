<?php

namespace App\Filament\Platform\Resources\SubscriptionPayments;

use App\Domain\Billing\SubscriptionPayments\Gateway\PaymentGatewayException;
use App\Domain\Billing\SubscriptionPayments\SubscriptionPayments;
use App\Filament\Platform\Resources\SubscriptionPayments\Pages\ListSubscriptionPayments;
use App\Models\SubscriptionPayment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Uplate pretplate platforme (docs/PAYMENTS.md). Rucni nalog se potvrdjuje akcijom "Oznaci placeno" (obavezna napomena, audit trag);
 * tek tada se pretplata aktivira. Tenant scope se zaobilazi (platform admin radi PREKO biznisa); odbrana je SubscriptionPaymentPolicy.
 */
class SubscriptionPaymentResource extends Resource
{
    protected static ?string $model = SubscriptionPayment::class;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('platform_admin') === true;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function getNavigationLabel(): string
    {
        return __('subscription_payments.admin.nav');
    }

    public static function getModelLabel(): string
    {
        return __('subscription_payments.admin.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('subscription_payments.admin.nav');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('organization.name')->label(__('subscription_payments.admin.practice'))->searchable(),
                TextColumn::make('plan_code')->label(__('subscription_payments.admin.plan'))->badge(),
                TextColumn::make('driver')->label(__('subscription_payments.admin.driver'))->badge(),
                TextColumn::make('status')->label(__('subscription_payments.admin.status'))->badge()
                    ->formatStateUsing(fn (string $state): string => __('subscription_payments.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        SubscriptionPayment::PAID => 'success',
                        SubscriptionPayment::PENDING => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('amount')
                    ->label(__('subscription_payments.admin.amount'))
                    ->getStateUsing(fn (SubscriptionPayment $record): string => $record->amount_minor === null
                        ? '—'
                        : number_format($record->amount_minor / 100, 2, ',', '.').' '.trim((string) $record->currency)),
                TextColumn::make('reference_number')->label(__('subscription_payments.admin.reference'))->searchable()->copyable(),
                TextColumn::make('due_on')->label(__('subscription_payments.admin.due'))->date('d.m.Y.')->placeholder('—'),
                TextColumn::make('paid_at')->label(__('subscription_payments.admin.paid_at'))->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('subscription_payments.admin.status'))->options([
                    SubscriptionPayment::PENDING => __('subscription_payments.status.pending'),
                    SubscriptionPayment::PAID => __('subscription_payments.status.paid'),
                    SubscriptionPayment::CANCELLED => __('subscription_payments.status.cancelled'),
                ]),
            ])
            ->recordActions([
                Action::make('confirm_manual')
                    ->label(__('subscription_payments.admin.confirm'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (SubscriptionPayment $record): bool => $record->driver === 'manual' && $record->status === SubscriptionPayment::PENDING)
                    ->requiresConfirmation()
                    ->modalDescription(__('subscription_payments.admin.confirm_note'))
                    ->schema([
                        Textarea::make('note')->label(__('subscription_payments.admin.note'))->required()->maxLength(500),
                    ])
                    ->action(function (SubscriptionPayment $record, array $data): void {
                        try {
                            app(SubscriptionPayments::class)->confirmManually($record, (int) auth()->id(), is_string($data['note'] ?? null) ? $data['note'] : '');
                        } catch (PaymentGatewayException) {
                            Notification::make()->title(__('subscription_payments.admin.confirm_failed'))->danger()->send();

                            return;
                        }

                        Notification::make()->title(__('subscription_payments.admin.confirmed'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptionPayments::route('/'),
        ];
    }
}
