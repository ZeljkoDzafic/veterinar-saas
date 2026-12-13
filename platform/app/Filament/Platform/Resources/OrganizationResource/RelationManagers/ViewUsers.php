<?php

namespace App\Filament\Platform\Resources\OrganizationResource\RelationManagers;

use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\GroupUserLimit;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ViewUsers extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Korisnici';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-users';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')
                ->email()
                ->required(),
            TextInput::make('first_name')
                ->required(),
            TextInput::make('last_name')
                ->required(),
            TextInput::make('phone')
                ->tel(),
            Select::make('status')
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
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('first_name')
                    ->label('Ime')
                    ->searchable(),
                TextColumn::make('last_name')
                    ->label('Prezime')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'suspended' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktivan',
                        'inactive' => 'Neaktivan',
                        'suspended' => 'Suspendovan',
                        default => $state,
                    }),
                TextColumn::make('pivot.roles')
                    ->label('Uloge')
                    ->badge()
                    ->color('gray')
                    ->getStateUsing(fn (User $record) => $record->pivot->roles ? implode(', ', $record->pivot->roles) : '—'),
                IconColumn::make('pivot.is_default')
                    ->label('Zadana')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Aktivan',
                        'inactive' => 'Neaktivan',
                        'suspended' => 'Suspendovan',
                    ]),
            ])
            ->headerActions([
                AttachAction::make()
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
            ->recordActions([
                DetachAction::make(),
                Action::make('toggle_default')
                    ->label(fn (User $record) => $record->pivot->is_default ? 'Ukloni kao zadano' : 'Postavi kao zadano')
                    ->icon(fn (User $record) => $record->pivot->is_default ? 'heroicon-o-star' : 'heroicon-o-star')
                    ->color(fn (User $record) => $record->pivot->is_default ? 'gray' : 'success')
                    ->action(fn (User $record) => $record->pivot->update(['is_default' => ! $record->pivot->is_default])),
            ])
            ->toolbarActions([
                DetachBulkAction::make(),
            ]);
    }
}
