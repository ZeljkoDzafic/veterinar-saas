<?php

namespace App\Filament\Practice\Resources\Invoices;

use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\InvoiceMedicationService;
use App\Filament\Practice\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Practice\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Practice\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Practice\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Support\TranslatedResource;
use App\Jobs\FiscalizeInvoice;
use App\Models\InventoryItem;
use App\Models\Invoice;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Invoice::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Naplata i inventar';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Osnovne informacije')
                ->schema([
                    Select::make('owner_id')
                        ->label('Vlasnik')
                        ->relationship('owner', 'first_name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => $record->getFullName())
                        ->required(),
                    Select::make('animal_id')
                        ->label('Životinja')
                        ->relationship('animal', 'name')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->name} ({$record->owner?->getFullName()})"),
                    Select::make('appointment_id')
                        ->label('Termin')
                        ->relationship('appointment', 'id')
                        ->searchable()
                        ->preload()
                        ->getOptionLabelFromRecordUsing(fn (object $record) => "{$record->animal?->name} - {$record->starts_at?->format('d.m.Y H:i')}"),
                    TextInput::make('invoice_number')
                        ->label('Broj računa')
                        ->required()
                        ->unique(ignoreRecord: true),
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
                ])->columns(2),

            Section::make('Datumi i iznosi')
                ->schema([
                    DatePicker::make('issue_date')
                        ->label('Datum izdavanja')
                        ->required()
                        ->default(now()),
                    DatePicker::make('due_date')
                        ->label('Dospeće')
                        ->required()
                        ->default(now()->addDays(30)),
                    DateTimePicker::make('paid_at')
                        ->label('Plaćeno')
                        ->placeholder('Automatski pri plaćanju'),
                    TextInput::make('subtotal')
                        ->label('Osnovica')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                    TextInput::make('vat_amount')
                        ->label('PDV')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                    TextInput::make('total')
                        ->label('Ukupno')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                    TextInput::make('paid_amount')
                        ->label('Plaćeno')
                        ->numeric()
                        ->prefix('BAM')
                        ->disabled(),
                ])->columns(4),

            Section::make('Fiskalizacija')
                ->schema([
                    TextInput::make('fiscal_number')
                        ->label('Fiskalni broj')
                        ->placeholder('Generira se automatski'),
                    Select::make('fiscalization_jurisdiction')
                        ->label('Jurisdikcija')
                        ->options([
                            'fbi' => 'Federacija BiH',
                            'rs' => 'Republika Srpska',
                            'serbia' => 'Srbija',
                            'mk' => 'Severna Makedonija',
                        ])
                        ->placeholder('—'),
                    TextInput::make('fiscalization_qr')
                        ->label('QR kod')
                        ->placeholder('Generira se automatski'),
                ])->columns(3),

            Section::make('Stavke računa')
                ->schema([
                    Repeater::make('line_items')
                        ->label('Stavke')
                        ->schema([
                            TextInput::make('description')
                                ->label('Opis')
                                ->required(),
                            TextInput::make('quantity')
                                ->label('Količina')
                                ->numeric()
                                ->default(1)
                                ->required(),
                            TextInput::make('unit_price')
                                ->label('Jedinična cijena')
                                ->numeric()
                                ->prefix('BAM')
                                ->required(),
                            TextInput::make('vat_rate')
                                ->label('PDV %')
                                ->numeric()
                                ->step(0.01)
                                ->default(17.00)
                                ->required(),
                            Select::make('service_id')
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
                TextColumn::make('invoice_number')
                    ->label('Broj računa')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('owner.full_name')
                    ->label('Vlasnik')
                    ->getStateUsing(fn (Invoice $record) => $record->owner?->getFullName() ?? '—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('animal.name')
                    ->label('Životinja')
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
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Invoice $record) => $record->status === 'draft'),
                Action::make('addMedication')
                    ->label('Dodaj lijek sa zalihe')
                    ->icon('heroicon-o-beaker')
                    ->visible(fn (Invoice $record) => $record->status === 'draft')
                    ->schema([
                        Select::make('inventory_item_id')->label('Artikal')->required()->searchable()
                            ->options(fn () => InventoryItem::query()->where('is_active', true)->where('is_controlled', false)
                                ->whereIn('type', ['medication', 'vaccine', 'consumable', 'diet', 'other'])->orderBy('name')->pluck('name', 'id')),
                        TextInput::make('quantity')->label('Količina')->numeric()->minValue(0.01)->required(),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        try {
                            app(InvoiceMedicationService::class)->addLine(
                                $record, InventoryItem::findOrFail($data['inventory_item_id']), (float) $data['quantity'],
                            );
                            Notification::make()->title('Stavka dodata, zaliha umanjena')->success()->send();
                        } catch (InsufficientStockException $e) {
                            Notification::make()->title('Nedovoljno zaliha')->body($e->getMessage())->danger()->send();
                        } catch (DomainException $e) {
                            Notification::make()->title('Stavka nije dodata')->body($e->getMessage() === 'price_missing' ? 'Artikal nema prodajnu cijenu.' : 'Artikal se ne može fakturisati ovdje.')->danger()->send();
                        }
                    }),
                Action::make('issue')
                    ->label('Izdaj')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (Invoice $record) => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(fn (Invoice $record) => $record->issue(auth()->user())),
                Action::make('fiscalize')
                    ->label('Fiskaliziraj')
                    ->icon('heroicon-o-qr-code')
                    ->color('warning')
                    ->visible(fn (Invoice $record) => $record->status === 'issued' && ! $record->fiscal_number)
                    ->action(function (Invoice $record) {
                        // Fail-closed (B-01): nothing is queued while the jurisdiction is not enabled.
                        if (! FiscalizeInvoice::isEnabled($record->fiscalization_jurisdiction ?? $record->organization?->fiscalization_jurisdiction)) {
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
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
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
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'view' => ViewInvoice::route('/{record}'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }
}
