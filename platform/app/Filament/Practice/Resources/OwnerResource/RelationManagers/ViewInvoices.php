<?php

namespace App\Filament\Practice\Resources\OwnerResource\RelationManagers;

use App\Models\Invoice;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ViewInvoices extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Računi';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-document-text';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('animal_id')
                ->label('Životinja')
                ->relationship('animal', 'name')
                ->searchable()
                ->preload(),
            TextInput::make('invoice_number')
                ->label('Broj računa')
                ->required(),
            Select::make('type')
                ->options([
                    'standard' => 'Standardni',
                    'proforma' => 'Proforma',
                    'credit_note' => 'Dobitni račun',
                    'debit_note' => 'Dugovni račun',
                ])
                ->default('standard'),
            Select::make('status')
                ->options([
                    'draft' => 'Nacrt',
                    'issued' => 'Izdat',
                    'paid' => 'Plaćen',
                    'partially_paid' => 'Djelomično plaćen',
                    'overdue' => 'Zakašnjelu',
                    'cancelled' => 'Otkazan',
                    'refunded' => 'Povraćen',
                ])
                ->default('draft'),
            DatePicker::make('issue_date')
                ->label('Datum izdavanja')
                ->required(),
            DatePicker::make('due_date')
                ->label('Dospeće')
                ->required(),
            TextInput::make('total')
                ->label('Ukupno')
                ->numeric()
                ->prefix('BAM')
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invoice_number')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Broj računa')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('Tip')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'standard' => 'primary',
                        'proforma' => 'gray',
                        'credit_note' => 'success',
                        'debit_note' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'standard' => 'Standardni',
                        'proforma' => 'Proforma',
                        'credit_note' => 'Dobitni',
                        'debit_note' => 'Dugovni',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state) {
                        'draft' => 'gray',
                        'issued' => 'primary',
                        'paid' => 'success',
                        'partially_paid' => 'info',
                        'overdue' => 'danger',
                        'cancelled' => 'gray',
                        'refunded' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Nacrt',
                        'issued' => 'Izdat',
                        'paid' => 'Plaćen',
                        'partially_paid' => 'Djelomično',
                        'overdue' => 'Zakašnjelu',
                        'cancelled' => 'Otkazan',
                        'refunded' => 'Povraćen',
                        default => $state,
                    }),
                TextColumn::make('issue_date')
                    ->label('Izdat')
                    ->date()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Dospeće')
                    ->date()
                    ->sortable()
                    ->color(fn (Invoice $record) => $record->isOverdue() ? 'danger' : 'primary'),
                TextColumn::make('total')
                    ->label('Ukupno')
                    ->money('BAM')
                    ->sortable(),
                TextColumn::make('balance')
                    ->label('Duguje')
                    ->getStateUsing(fn (Invoice $record) => $record->getBalance())
                    ->money('BAM')
                    ->color(fn (Invoice $record) => $record->getBalance() > 0 ? 'danger' : 'success'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Nacrt',
                        'issued' => 'Izdat',
                        'paid' => 'Plaćen',
                        'partially_paid' => 'Djelomično',
                        'overdue' => 'Zakašnjelu',
                        'cancelled' => 'Otkazan',
                        'refunded' => 'Povraćen',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('issue_date', 'desc');
    }
}
