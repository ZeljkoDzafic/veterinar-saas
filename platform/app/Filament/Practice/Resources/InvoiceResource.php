<?php

namespace App\Filament\Practice\Resources;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\InvoiceMedicationService;
use App\Filament\Practice\Resources\InvoiceResource\Pages;
use App\Filament\Support\TranslatedResource;
use App\Jobs\FiscalizeInvoice;
use App\Models\InventoryItem;
use App\Models\Invoice;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Osnovne informacije')
                ->schema([
                    Forms\Components\Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Forms\Components\Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Forms\Components\Select::make('appointment_id')
                        ->label('Termin')
                        ->relationship('appointment', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->animal?->name} - {$record->starts_at?->format('d.m.Y H:i')}"),
                    Forms\Components\TextInput::make('invoice_number')
                        ->label('Broj računa')
                        ->required()
                        ->unique(ignoreRecord: true),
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
                ])->columns(2),

            Forms\Components\Section::make('Datumi i iznosi')
                ->schema([
                    Forms\Components\DatePicker::make('issue_date')
                        ->label('Datum izdavanja')
                        ->required()
                        ->default(now()),
                    Forms\Components\DatePicker::make('due_date')
                        ->label('Dospeće')
                        ->required()
                        ->default(now()->addDays(30)),
                    Forms\Components\DateTimePicker::make('paid_at')
                        ->label('Plaćeno')
                        ->placeholder('Automatski pri plaćanju'),
                    Forms\Components\TextInput::make('subtotal')
                        ->label('Osnovica')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                    Forms\Components\TextInput::make('vat_amount')
                        ->label('PDV')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                    Forms\Components\TextInput::make('total')
                        ->label('Ukupno')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                    Forms\Components\TextInput::make('paid_amount')
                        ->label('Plaćeno')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                ])->columns(4),

            Forms\Components\Section::make('Fiskalizacija')
                ->schema([
                    Forms\Components\TextInput::make('fiscal_number')
                        ->label('Fiskalni broj')
                        ->placeholder('Generira se automatski'),
                    Forms\Components\Select::make('fiscalization_jurisdiction')
                        ->label('Jurisdikcija')
                        ->options([
                            'fbi' => 'Federacija BiH',
                            'rs' => 'Republika Srpska',
                            'serbia' => 'Srbija',
                            'mk' => 'Severna Makedonija',
                        ])
                        ->default(config('fiscalization.default')),
                    Forms\Components\TextInput::make('fiscalization_qr')
                        ->label('QR kod')
                        ->placeholder('Generira se automatski'),
                ])->columns(3),

            Forms\Components\Section::make('Stavke računa')
                ->schema([
                    Forms\Components\Repeater::make('line_items')
                        ->label('Stavke')
                        ->schema([
                            Forms\Components\TextInput::make('description')
                                ->label('Opis')
                                ->required(),
                            Forms\Components\TextInput::make('quantity')
                                ->label('Količina')
                                ->numeric()
                                ->default(1)
                                ->required(),
                            Forms\Components\TextInput::make('unit_price')
                                ->label('Jedinična cijena')
                                ->numeric()
                                ->prefix('BAM')
                                ->required(),
                            Forms\Components\TextInput::make('vat_rate')
                                ->label('PDV %')
                                ->numeric()
                                ->step(0.01)
                                ->default(17.00)
                                ->required(),
                            Forms\Components\Select::make('service_id')
                                ->label('Usluga')
                                ->relationship('service', 'name')
                                ->searchable()
                                ->preload(),
                        ])
                        ->columns(5)
                        ->itemLabel(fn (array $state): string => $state['description'] ?? 'Stavka')
                        ->defaultItems(0),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('Broj računa')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Invoice $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('animal.name')
                    ->label('Životinja')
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
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Invoice $record) => $record->status === 'draft'),
                Tables\Actions\Action::make('addMedication')
                    ->label('Dodaj lijek sa zalihe')
                    ->icon('heroicon-o-beaker')
                    ->visible(fn (Invoice $record) => $record->status === 'draft')
                    ->form([
                        Forms\Components\Select::make('inventory_item_id')->label('Artikal')->required()->searchable()
                            ->options(fn () => InventoryItem::query()->where('is_active', true)->where('is_controlled', false)
                                ->whereIn('type', ['medication', 'vaccine', 'consumable', 'diet', 'other'])->orderBy('name')->pluck('name', 'id')),
                        Forms\Components\TextInput::make('quantity')->label('Količina')->numeric()->minValue(0.01)->required(),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        try {
                            app(InvoiceMedicationService::class)->addLine(
                                $record, InventoryItem::findOrFail($data['inventory_item_id']), (float) $data['quantity'],
                            );
                            Notification::make()->title('Stavka dodata, zaliha umanjena')->success()->send();
                        } catch (InsufficientStockException $e) {
                            Notification::make()->title('Nedovoljno zaliha')->body($e->getMessage())->danger()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title('Stavka nije dodata')->body($e->getMessage() === 'price_missing' ? 'Artikal nema prodajnu cijenu.' : 'Artikal se ne može fakturisati ovdje.')->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('issue')
                    ->label('Izdaj')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (Invoice $record) => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(fn (Invoice $record) => $record->issue(auth()->user())),
                Tables\Actions\Action::make('fiscalize')
                    ->label('Fiskaliziraj')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->visible(fn (Invoice $record) => $record->status === 'issued' && ! $record->fiscal_number)
                    ->action(function (Invoice $record) {
                        // Fail-closed (B-01): nothing is queued while the jurisdiction is not enabled.
                        if (! FiscalizeInvoice::isEnabled($record->fiscalization_jurisdiction)) {
                            Notification::make()
                                ->title('Fiskalizacija nije uključena')
                                ->body('Fiskalizacija je isključena dok se ne potvrdi sertifikovano okruženje za vašu jurisdikciju. Račun nije poslan.')
                                ->warning()
                                ->send();

                            return;
                        }

                        FiscalizeInvoice::dispatch($record->id, $record->organization_id);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (Invoice $record) => $record->status === 'draft'),
                ]),
            ])
            ->defaultSort('issue_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
