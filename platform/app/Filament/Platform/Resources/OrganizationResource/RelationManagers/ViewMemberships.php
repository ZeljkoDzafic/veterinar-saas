<?php

namespace App\Filament\Platform\Resources\OrganizationResource\RelationManagers;

use App\Models\Membership;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewMemberships extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Pretplate';

    protected static ?string $icon = 'heroicon-o-credit-card';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('plan')
                ->options([
                    'starter' => 'Starter',
                    'professional' => 'Professional',
                    'enterprise' => 'Enterprise',
                ])
                ->required(),
            Forms\Components\Select::make('billing_cycle')
                ->options([
                    'monthly' => 'Mjesečno',
                    'yearly' => 'Godišnje',
                ])
                ->required(),
            Forms\Components\TextInput::make('price')
                ->numeric()
                ->prefix('BAM')
                ->required(),
            Forms\Components\Select::make('status')
                ->options([
                    'trial' => 'Probni period',
                    'active' => 'Aktivna',
                    'past_due' => 'Zakašnjelu',
                    'cancelled' => 'Otkazana',
                    'expired' => 'Istekla',
                ])
                ->required(),
            Forms\Components\DateTimePicker::make('trial_ends_at')
                ->label('Kraj probnog perioda'),
            Forms\Components\DateTimePicker::make('current_period_ends_at')
                ->label('Kraj tekućeg perioda'),
            Forms\Components\TextInput::make('payment_provider')
                ->label('Plaćni servis'),
            Forms\Components\TextInput::make('payment_provider_subscription_id')
                ->label('ID pretplate u servisu'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('plan')
            ->columns([
                Tables\Columns\BadgeColumn::make('plan')
                    ->colors([
                        'gray' => 'starter',
                        'primary' => 'professional',
                        'warning' => 'enterprise',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'starter' => 'Starter',
                        'professional' => 'Professional',
                        'enterprise' => 'Enterprise',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('billing_cycle')
                    ->label('Ciklus naplate')
                    ->colors([
                        'info' => 'monthly',
                        'success' => 'yearly',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'monthly' => 'Mjesečno',
                        'yearly' => 'Godišnje',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('price')
                    ->label('Cijena')
                    ->money('BAM')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'trial',
                        'success' => 'active',
                        'danger' => 'past_due',
                        'gray' => 'cancelled',
                        'secondary' => 'expired',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'trial' => 'Probni period',
                        'active' => 'Aktivna',
                        'past_due' => 'Zakašnjelu',
                        'cancelled' => 'Otkazana',
                        'expired' => 'Istekla',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('trial_ends_at')
                    ->label('Kraj probnog')
                    ->dateTime()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('current_period_ends_at')
                    ->label('Kraj perioda')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('plan')
                    ->options([
                        'starter' => 'Starter',
                        'professional' => 'Professional',
                        'enterprise' => 'Enterprise',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'trial' => 'Probni period',
                        'active' => 'Aktivna',
                        'past_due' => 'Zakašnjelu',
                        'cancelled' => 'Otkazana',
                        'expired' => 'Istekla',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('cancel')
                    ->label('Otkazi')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Membership $record) => in_array($record->status, ['trial', 'active', 'past_due']))
                    ->requiresConfirmation()
                    ->action(fn (Membership $record) => $record->cancel()),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
}
