<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Scheduling\StaffCalendar;
use App\Filament\Practice\Resources\Appointments\AppointmentResource;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\Practitioner;
use App\Support\Authorization\PanelAccess;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Throwable;

/** Kalendar termina za osoblje: dan / sedmica / mjesec, filter po veterinaru. */
class AppointmentCalendar extends Page
{
    use HidesWarehouseNavigation;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar';

    protected static string|\UnitEnum|null $navigationGroup = 'Raspored i hitna pomoć';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.practice.pages.appointment-calendar';

    protected static ?string $slug = 'calendar';

    public string $view_mode = 'week';

    public string $date = '';

    public ?string $practitionerId = null;

    public bool $showCancelled = false;

    public static function getNavigationLabel(): string
    {
        return __('scheduling.calendar.nav');
    }

    public function getTitle(): string
    {
        return __('scheduling.calendar.title');
    }

    public static function canAccess(): bool
    {
        return PanelAccess::isMember();
    }

    public function mount(): void
    {
        $this->date = now()->toDateString();
    }

    public function setViewMode(string $mode): void
    {
        $this->view_mode = app(StaffCalendar::class)->normalize($mode);
    }

    public function previous(): void
    {
        $this->date = app(StaffCalendar::class)->shift($this->view_mode, $this->anchor(), -1)->toDateString();
    }

    public function next(): void
    {
        $this->date = app(StaffCalendar::class)->shift($this->view_mode, $this->anchor(), 1)->toDateString();
    }

    public function today(): void
    {
        $this->date = now()->toDateString();
    }

    public function anchor(): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($this->date ?: now()->toDateString());
        } catch (Throwable) {
            return CarbonImmutable::now();
        }
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        return app(StaffCalendar::class)->days($this->view_mode, $this->anchor());
    }

    /** @return Collection<string, Collection<int, array<string, mixed>>> */
    public function appointments(): Collection
    {
        return app(StaffCalendar::class)->appointmentsByDay($this->view_mode, $this->anchor(), $this->practitionerId, $this->showCancelled);
    }

    /** @return array<int|string, string> */
    public function practitioners(): array
    {
        $options = [];
        /** @var iterable<Practitioner> $practitioners */
        $practitioners = Practitioner::query()->where('is_active', true)->orderBy('last_name')->get();
        foreach ($practitioners as $practitioner) {
            $options[$practitioner->id] = $practitioner->getFullName();
        }

        return $options;
    }

    public function appointmentUrl(int|string $id): string
    {
        return AppointmentResource::getUrl('view', ['record' => $id]);
    }
}
