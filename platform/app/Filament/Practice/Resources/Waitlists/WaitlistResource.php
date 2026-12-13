<?php

namespace App\Filament\Practice\Resources\Waitlists;

use App\Filament\Practice\Resources\Waitlists\Pages\ListWaitlists;
use App\Filament\Support\TranslatedResource;
use App\Models\Waitlist;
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
 * D-03 / lista čekanja za osoblje: ko čeka koji termin, ko je dobio ponudu i do kada. Ponudu pri otkazivanju šalje
 * `WaitlistService` (kaskada kanala); ovdje osoblje samo vidi stanje i može stavku skinuti s liste ili je označiti kao
 * zakazanu ručno. Termin se ne rezerviše ponudom niti ovim ekranom (Ustav §5: zakazivanje ide kroz uobičajen tok).
 */
class WaitlistResource extends Resource
{
    use TranslatedResource;

    protected static ?string $model = Waitlist::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 15;

    public const STATUSES = ['waiting', 'notified', 'booked', 'expired', 'cancelled'];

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
            $count = Waitlist::query()->whereIn('status', ['waiting', 'notified'])->count();
        } catch (\Throwable) {
            return null;
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('waitlist.'.$k);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['owner', 'animal', 'service']))
            ->columns([
                TextColumn::make('owner.last_name')->label($t('owner'))->formatStateUsing(fn ($state, Waitlist $r) => trim((string) data_get($r, 'owner.first_name', '').' '.(string) data_get($r, 'owner.last_name', '')))
                    ->description(fn (Waitlist $r) => (string) data_get($r, 'owner.phone', ''))->searchable(query: function (Builder $query, string $search): Builder {
                        $like = '%'.addcslashes($search, '%_\\').'%';

                        return $query->whereHas('owner', fn (Builder $o) => $o->where('first_name', 'ilike', $like)->orWhere('last_name', 'ilike', $like));
                    }),
                TextColumn::make('animal.name')->label($t('animal'))->searchable(),
                TextColumn::make('service.name')->label($t('service')),
                TextColumn::make('preferred_date_from')->label($t('from'))->date('d.m.Y.')->sortable(),
                TextColumn::make('preferred_date_to')->label($t('to'))->date('d.m.Y.')->placeholder('-'),
                TextColumn::make('urgency')->label($t('urgency'))->badge()->formatStateUsing(fn (?string $state) => $state === null ? '-' : (trans()->has('waitlist.urgencies.'.$state) ? $t('urgencies.'.$state) : $state))
                    ->color(fn (?string $state): string => match ($state) {
                        'urgent' => 'danger', 'soon' => 'warning', default => 'gray'
                    }),
                TextColumn::make('status')->label($t('status'))->badge()->formatStateUsing(fn (string $state) => $t('statuses.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'notified' => 'warning', 'booked' => 'success', 'expired', 'cancelled' => 'gray', default => 'info'
                    }),
                TextColumn::make('expires_at')->label($t('offer_until'))->dateTime('d.m.Y. H:i')->placeholder('-'),
                TextColumn::make('created_at')->label($t('joined'))->dateTime('d.m.Y. H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label($t('status'))->options(collect(self::STATUSES)->mapWithKeys(fn (string $s) => [$s => $t('statuses.'.$s)])->all())->default('waiting'),
            ])
            ->recordActions([
                Action::make('markBooked')->label($t('mark_booked'))->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Waitlist $r) => in_array($r->status, ['waiting', 'notified'], true))->requiresConfirmation()->modalDescription($t('mark_booked_help'))
                    ->action(fn (Waitlist $r) => self::set($r, 'booked')),
                Action::make('remove')->label($t('remove'))->icon('heroicon-o-x-circle')->color('gray')
                    ->visible(fn (Waitlist $r) => in_array($r->status, ['waiting', 'notified'], true))->requiresConfirmation()
                    ->action(fn (Waitlist $r) => self::set($r, 'cancelled')),
            ])
            ->defaultSort('id', 'desc');
    }

    private static function set(Waitlist $entry, string $status): void
    {
        if (! in_array($entry->status, ['waiting', 'notified'], true)) {
            return;
        }
        $attributes = ['status' => $status];
        if ($status === 'booked') {
            $attributes['booked_at'] = now();
        }
        $entry->forceFill($attributes)->save();
        app(AuditLogger::class)->record('waitlist.'.$status.'_by_staff', $entry, ['waitlist_id' => $entry->id], entityId: $entry->id);
        Notification::make()->success()->title(__('waitlist.saved'))->send();
    }

    public static function getPages(): array
    {
        return ['index' => ListWaitlists::route('/')];
    }
}
