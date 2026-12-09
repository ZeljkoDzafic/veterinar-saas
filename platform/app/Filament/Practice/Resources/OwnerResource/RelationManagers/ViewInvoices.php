<?php

namespace App\Filament\Practice\Resources\OwnerResource\RelationManagers;

use App\Models\Invoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ViewInvoices extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Računi';

    protected static ?string $icon = 'heroicon-o-document-text';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('animal_id')
                ->label('Životinja')
                ->relationship('animal', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\TextInput::make('invoice_number')
                ->label('Broj računa')
                ->required(),
            Forms\Components\Select::make('type')
                ->options([
                    'standard' => 'Standardni',
                    'proforma' => 'Proforma',
                    'credit_note' => 'Dobitni račun',
                    'debit_note' => 'Dugovni račun',
                ])
                ->default('standard'),
            Forms\Components\Select::make('status')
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
            Forms\Components\DatePicker::make('issue_date')
                ->label('Datum izdavanja')
                ->required(),
            Forms\Components\DatePicker::make('due_date')
                ->label('Dospeće')
                ->required(),
            Forms\Components\TextInput::make('total')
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
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Broj računa')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tip')
                    ->colors([
                        'primary' => 'standard',
                        'gray' => 'proforma',
                        'success' => 'credit_note',
                        'warning' => 'debit_note',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'standard' => 'Standardni',
                        'proforma' => 'Proforma',
                        'credit_note' => 'Dobitni',
                        'debit_note' => 'Dugovni',
                        default => $state,
                    }),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray' => 'draft',
                        'primary' => 'issued',
                        'success' => 'paid',
                        'info' => 'partially_paid',
                        'danger' => 'overdue',
                        'secondary' => 'cancelled',
                        'warning' => 'refunded',
                    ])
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
                Tables\Columns\TextColumn::make('issue_date')
                    ->label('Izdat')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Dospeće')
                    ->date()
                    ->sortable()
                    ->color(fn (Invoice $record) => $record->isOverdue() ? 'danger' : 'primary'),
                Tables\Columns\TextColumn::make('total')
                    ->label('Ukupno')
                    ->money('BAM')
                    ->sortable(),
                Tables\Columns\TextColumn::make('balance')
                    ->label('Duguje')
                    ->getStateUsing(fn (Invoice $record) => $record->getBalance())
                    ->money('BAM')
                    ->color(fn (Invoice $record) => $record->getBalance() > 0 ? 'danger' : 'success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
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
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('issue_date', 'desc');
    }
}
