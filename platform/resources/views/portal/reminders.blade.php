<x-portal.layout :title="__('portal_web.nav.reminders')" active="more">
    <h1>{{ __('portal_web.nav.reminders') }}</h1>
    <p class="pw-muted">{{ __('portal_web.reminders.intro', ['days' => $days]) }}
        @foreach([30, 90, 365] as $d)@if($d !== $days) <a href="{{ route('portal.reminders', ['days' => $d]) }}">{{ __('portal_web.reminders.next_days', ['days' => $d]) }}</a>@endif @endforeach
    </p>
    @include('portal._reminders', ['items' => $reminders])
</x-portal.layout>
