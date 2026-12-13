@php($d = $this->getData())
<div>
@if(count($d['withdrawals']) > 0 || count($d['samples']['waiting']) > 0 || count($d['samples']['unreleased']) > 0)
<x-filament-widgets::widget>
    <x-filament::section :heading="__('livestock.staff.title')" :description="__('livestock.staff.description')" icon="heroicon-o-exclamation-triangle">
        <div class="grid gap-4 sm:grid-cols-3" data-testid="livestock-attention">
            <div>
                <h4 class="font-semibold">{{ __('livestock.staff.withdrawals') }}</h4>
                @forelse($d['withdrawals'] as $w)
                    <p class="text-sm">{{ $w['subject'] }} · {{ $w['product'] }} · {{ __('livestock.staff.kind.'.$w['kind']) }}: {{ $w['until']->format('d.m.Y.') }} ({{ __('livestock.staff.days_left', ['n' => $w['days_left']]) }})</p>
                @empty
                    <p class="text-sm opacity-70">{{ __('livestock.staff.none') }}</p>
                @endforelse
            </div>
            <div>
                <h4 class="font-semibold">{{ __('livestock.staff.waiting') }}</h4>
                @forelse($d['samples']['waiting'] as $s)
                    <p class="text-sm"><a href="{{ $d['url'] }}">{{ $s['code'] }}</a> · {{ $s['type'] }} · {{ __('livestock.staff.days_waiting', ['n' => $s['days']]) }}</p>
                @empty
                    <p class="text-sm opacity-70">{{ __('livestock.staff.none') }}</p>
                @endforelse
            </div>
            <div>
                <h4 class="font-semibold">{{ __('livestock.staff.unreleased') }}</h4>
                @forelse($d['samples']['unreleased'] as $s)
                    <p class="text-sm"><a href="{{ $d['url'] }}">{{ $s['code'] }}</a> · {{ $s['type'] }} · {{ __('livestock.staff.days_waiting', ['n' => $s['days']]) }}</p>
                @empty
                    <p class="text-sm opacity-70">{{ __('livestock.staff.none') }}</p>
                @endforelse
            </div>
        </div>
        <p class="mt-3 text-xs opacity-70">{{ __('livestock.staff.disclaimer') }}</p>
    </x-filament::section>
</x-filament-widgets::widget>
@endif
</div>
