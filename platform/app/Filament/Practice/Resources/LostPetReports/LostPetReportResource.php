<?php

namespace App\Filament\Practice\Resources\LostPetReports;

use App\Domain\Clinical\AnimalChartService;
use App\Domain\Pets\LostPetPhotoService;
use App\Filament\Practice\Resources\Animals\AnimalResource;
use App\Filament\Practice\Resources\LostPetReports\Pages\ListLostPetReports;
use App\Filament\Support\TranslatedResource;
use App\Models\LostPetReport;
use App\Support\Audit\AuditLogger;
use App\Support\Authorization\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * TB-12: osoblje vidi prijave izgubljenih ljubimaca svojih vlasnika i traži po mikročipu (15 cifara, razmaci i crtice se
 * ignorišu) ili po javnoj referenci prijave (UUID iz QR/linka). Samo čitanje plus zatvaranje prijave (pronađen / zatvoreno);
 * prijavu kreira vlasnik. Prikazuje se samo ambulanta osoblja (RLS + TenantScope); koordinate se ne čuvaju nigdje.
 */
class LostPetReportResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = LostPetReport::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 20;

    public static function canViewAny(): bool
    {
        return PanelAccess::allows('appointment.book');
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

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = LostPetReport::query()->where('status', 'active')->count();
        } catch (\Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('lost_pets.'.$k);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['animal.species', 'owner']))
            ->columns([
                TextColumn::make('animal.name')->label($t('animal'))->searchable()->sortable(),
                TextColumn::make('animal.microchip')->label($t('microchip'))->placeholder('-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $chip = AnimalChartService::normalizeMicrochip($search);
                        $uuid = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', trim($search)) === 1 ? strtolower(trim($search)) : null;

                        return $query->where(function (Builder $q) use ($chip, $uuid, $search): void {
                            $q->whereHas('animal', fn (Builder $a) => $a->where('name', 'ilike', '%'.addcslashes($search, '%_\\').'%')
                                ->when($chip !== null, fn (Builder $a) => $a->orWhere('microchip', $chip)))
                                ->when($uuid !== null, fn (Builder $w) => $w->orWhere('public_id', $uuid));
                        });
                    }),
                TextColumn::make('animal.species.code')->label($t('species'))->placeholder('-'),
                TextColumn::make('owner.last_name')->label($t('owner'))->formatStateUsing(fn ($state, LostPetReport $r) => trim((string) data_get($r, 'owner.first_name', '').' '.(string) data_get($r, 'owner.last_name', '')))
                    ->description(fn (LostPetReport $r) => (string) data_get($r, 'owner.phone', '')),
                TextColumn::make('last_seen_area')->label($t('area'))->placeholder('-')->limit(40),
                TextColumn::make('last_seen_at')->label($t('seen_at'))->dateTime('d.m.Y. H:i')->placeholder('-')->sortable(),
                TextColumn::make('status')->label($t('status'))->badge()
                    ->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'danger', 'found' => 'success', default => 'gray',
                    }),
                TextColumn::make('created_at')->label($t('reported'))->dateTime('d.m.Y. H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label($t('status'))->options(collect(LostPetReport::STATUSES)->mapWithKeys(fn (string $s) => [$s => $t('statuses.'.$s)])->all())->default('active'),
            ])
            ->searchPlaceholder($t('search_placeholder'))
            ->splitSearchTerms(false) // a chip typed with spaces or dashes is ONE term
            ->recordActions([
                Action::make('viewAnimal')->label($t('open_animal'))->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (LostPetReport $r): string => AnimalResource::getUrl('view', ['record' => $r->animal_id])),
                Action::make('markFound')->label($t('mark_found'))->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (LostPetReport $r) => $r->status === 'active')->requiresConfirmation()
                    ->action(fn (LostPetReport $r) => self::close($r, 'found')),
                Action::make('close')->label($t('close'))->icon('heroicon-o-x-circle')->color('gray')
                    ->visible(fn (LostPetReport $r) => $r->status === 'active')->requiresConfirmation()
                    ->action(fn (LostPetReport $r) => self::close($r, 'closed')),
            ])
            ->defaultSort('id', 'desc');
    }

    private static function close(LostPetReport $report, string $status): void
    {
        if ($report->status !== 'active' || ! in_array($status, ['found', 'closed'], true)) {
            return;
        }
        $report->update(['status' => $status, 'resolved_at' => now()]);
        app(LostPetPhotoService::class)->remove($report);
        app(AuditLogger::class)->record('lost_pet.resolved_by_staff', $report, ['report_id' => $report->id, 'status' => $status], entityId: $report->id);
        Notification::make()->success()->title(__('lost_pets.closed'))->send();
    }

    public static function getPages(): array
    {
        return ['index' => ListLostPetReports::route('/')];
    }
}
