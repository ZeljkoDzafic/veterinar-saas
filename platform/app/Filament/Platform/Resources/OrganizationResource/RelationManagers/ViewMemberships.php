<?php

namespace App\Filament\Platform\Resources\OrganizationResource\RelationManagers;

use App\Models\Membership;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ViewMemberships extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Pretplate';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-credit-card';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('plan')
                ->options([
                    'starter' => 'Starter',
                    'professional' => 'Professional',
                    'enterprise' => 'Enterprise',
                ])
                ->required(),
            Select::make('billing_cycle')
                ->options([
                    'monthly' => 'Mjesečno',
                    'yearly' => 'Godišnje',
                ])
                ->required(),
            TextInput::make('price')
                ->numeric()
                ->prefix('BAM')
                ->required(),
            Select::make('status')
                ->options([
                    'trial' => 'Probni period',
                    'active' => 'Aktivna',
                    'past_due' => 'Zakašnjelu',
                    'cancelled' => 'Otkazana',
                    'expired' => 'Istekla',
                ])
                ->required(),
            DateTimePicker::make('trial_ends_at')
                ->label('Kraj probnog perioda'),
            DateTimePicker::make('current_period_ends_at')
                ->label('Kraj tekućeg perioda'),
            TextInput::make('payment_provider')
                ->label('Plaćni servis'),
            TextInput::make('payment_provider_subscription_id')
                ->label('ID pretplate u servisu'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('plan')
            ->columns([
                TextColumn::make('plan')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'starter' => 'gray',
                        'professional' => 'primary',
                        'enterprise' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'starter' => 'Starter',
                        'professional' => 'Professional',
                        'enterprise' => 'Enterprise',
                        default => $state,
                    }),
                TextColumn::make('billing_cycle')
                    ->label('Ciklus naplate')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'monthly' => 'info',
                        'yearly' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'monthly' => 'Mjesečno',
                        'yearly' => 'Godišnje',
                        default => $state,
                    }),
                TextColumn::make('price')
                    ->label('Cijena')
                    ->money('BAM')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'trial' => 'warning',
                        'active' => 'success',
                        'past_due' => 'danger',
                        'cancelled' => 'gray',
                        'expired' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'trial' => 'Probni period',
                        'active' => 'Aktivna',
                        'past_due' => 'Zakašnjelu',
                        'cancelled' => 'Otkazana',
                        'expired' => 'Istekla',
                        default => $state,
                    }),
                TextColumn::make('trial_ends_at')
                    ->label('Kraj probnog')
                    ->dateTime()
                    ->toggleable(),
                TextColumn::make('current_period_ends_at')
                    ->label('Kraj perioda')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('plan')
                    ->options([
                        'starter' => 'Starter',
                        'professional' => 'Professional',
                        'enterprise' => 'Enterprise',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'trial' => 'Probni period',
                        'active' => 'Aktivna',
                        'past_due' => 'Zakašnjelu',
                        'cancelled' => 'Otkazana',
                        'expired' => 'Istekla',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('cancel')
                    ->label('Otkazi')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Membership $record) => in_array($record->status, ['trial', 'active', 'past_due']))
                    ->requiresConfirmation()
                    ->action(fn (Membership $record) => $record->cancel()),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
