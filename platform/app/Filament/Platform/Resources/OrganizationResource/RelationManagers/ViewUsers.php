<?php

namespace App\Filament\Platform\Resources\OrganizationResource\RelationManagers;

use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\GroupUserLimit;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewUsers extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Korisnici';

    protected static ?string $icon = 'heroicon-o-users';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('email')
                ->email()
                ->required(),
            Forms\Components\TextInput::make('first_name')
                ->required(),
            Forms\Components\TextInput::make('last_name')
                ->required(),
            Forms\Components\TextInput::make('phone')
                ->tel(),
            Forms\Components\Select::make('status')
                ->options([
                    'active' => 'Aktivan',
                    'inactive' => 'Neaktivan',
                    'suspended' => 'Suspendovan',
                ])
                ->default('active'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('email')
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_name')
                    ->label('Ime')
                    ->searchable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label('Prezime')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                        'danger' => 'suspended',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivan',
                        'inactive' => 'Neaktivan',
                        'suspended' => 'Suspendovan',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('pivot.roles')
                    ->label('Uloge')
                    ->badge()
                    ->color('gray')
                    ->getStateUsing(fn (User $record) => $record->pivot->roles ? implode(', ', $record->pivot->roles) : '—'),
                Tables\Columns\IconColumn::make('pivot.is_default')
                    ->label('Zadana')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivan',
                        'inactive' => 'Neaktivan',
                        'suspended' => 'Suspendovan',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['email', 'first_name', 'last_name'])
                    // TG-10: ograničenje broja korisnika grupacije; provjera i upis idu u jednoj transakciji (`using`).
                    ->using(function (array $data, RelationManager $livewire): void {
                        try {
                            app(GroupUserLimit::class)->attach($livewire->getOwnerRecord(), (int) $data['recordId']);
                        } catch (GroupRuleViolation $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\DetachAction::make(),
                Tables\Actions\Action::make('toggle_default')
                    ->label(fn (User $record) => $record->pivot->is_default ? 'Ukloni kao zadano' : 'Postavi kao zadano')
                    ->icon(fn (User $record) => $record->pivot->is_default ? 'heroicon-o-star' : 'heroicon-o-star')
                    ->color(fn (User $record) => $record->pivot->is_default ? 'gray' : 'success')
                    ->action(fn (User $record) => $record->pivot->update(['is_default' => ! $record->pivot->is_default])),
            ])
            ->bulkActions([
                Tables\Actions\DetachBulkAction::make(),
            ]);
    }
}
