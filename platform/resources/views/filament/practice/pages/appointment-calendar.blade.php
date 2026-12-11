<x-filament-panels::page>
    @php
        $anchor = $this->anchor();
        $days = $this->days();
        $byDay = $this->appointments();
        $month = $this->view_mode === 'month';
        $badge = [
            'cancelled' => 'bg-red-100 text-red-800', 'cancelled_by_vet' => 'bg-red-100 text-red-800',
            'cancelled_justified' => 'bg-amber-100 text-amber-800', 'slot_exceeded' => 'bg-amber-100 text-amber-800',
            'no_show' => 'bg-gray-200 text-gray-700', 'completed' => 'bg-green-100 text-green-800',
        ];
    @endphp

    <div class="flex flex-wrap items-center gap-2">
        <x-filament::button color="gray" wire:click="previous">&larr;</x-filament::button>
        <x-filament::button color="gray" wire:click="today">{{ __('scheduling.calendar.today') }}</x-filament::button>
        <x-filament::button color="gray" wire:click="next">&rarr;</x-filament::button>
        <span class="font-semibold px-2" data-testid="calendar-title">
            @if ($this->view_mode === 'day') {{ $anchor->format('d.m.Y') }}
            @elseif ($this->view_mode === 'week') {{ $days[0]->format('d.m.') }} &ndash; {{ end($days)->format('d.m.Y') }}
            @else {{ $anchor->format('m.Y') }} @endif
        </span>
        <span class="ml-auto flex gap-1">
            @foreach (['day', 'week', 'month'] as $mode)
                <x-filament::button size="sm" :color="$this->view_mode === $mode ? 'primary' : 'gray'" wire:click="setViewMode('{{ $mode }}')">{{ __('scheduling.calendar.'.$mode) }}</x-filament::button>
            @endforeach
        </span>
    </div>

    <div class="flex flex-wrap items-center gap-4 text-sm">
        <label>{{ __('scheduling.calendar.practitioner') }}
            <select wire:model.live="practitionerId" class="rounded border p-1">
                <option value="">{{ __('scheduling.calendar.all_practitioners') }}</option>
                @foreach ($this->practitioners() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label><input type="checkbox" wire:model.live="showCancelled"> {{ __('scheduling.calendar.show_cancelled') }}</label>
    </div>

    <div class="grid gap-2 {{ $this->view_mode === 'day' ? 'grid-cols-1' : 'grid-cols-1 md:grid-cols-7' }}" data-testid="calendar-grid">
        @foreach ($days as $day)
            @php($items = $byDay->get($day->format('Y-m-d'), collect()))
            <div class="rounded-lg ring-1 ring-gray-950/10 p-2 min-h-24 {{ $month && $day->month !== $anchor->month ? 'opacity-50' : '' }}" data-date="{{ $day->format('Y-m-d') }}">
                <div class="text-xs font-semibold mb-1">{{ $day->translatedFormat('D d.m.') }}</div>
                @forelse ($items->take($month ? 3 : 100) as $a)
                    <a href="{{ $this->appointmentUrl($a['id']) }}" class="block rounded p-1 mb-1 text-xs hover:bg-gray-50" data-appointment="{{ $a['id'] }}">
                        <span class="font-medium">{{ $a['start'] }}&ndash;{{ $a['end'] }}</span> {{ $a['animal'] }}
                        <span class="text-gray-500">{{ $a['service'] }}@if($a['practitioner']) &middot; {{ $a['practitioner'] }}@endif</span>
                        <span class="inline-block rounded px-1 {{ $badge[$a['status']] ?? 'bg-blue-100 text-blue-800' }}">{{ $a['status_label'] }}</span>
                    </a>
                @empty
                    @unless ($month)
                        <p class="text-xs text-gray-400">{{ __('scheduling.calendar.empty') }}</p>
                    @endunless
                @endforelse
                @if ($month && $items->count() > 3)
                    <p class="text-xs text-gray-500">+{{ $items->count() - 3 }} {{ __('scheduling.calendar.more') }}</p>
                @endif
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
