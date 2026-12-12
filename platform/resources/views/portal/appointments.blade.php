<x-portal.layout :title="__('portal_web.nav.appointments')" active="appointments">
    <h1>{{ __('portal_web.nav.appointments') }}</h1>
    <p><a class="mv-btn mv-btn-primary" href="{{ route('portal.booking') }}">{{ __('portal_web.appointments.book') }}</a></p>
    <h2>{{ __('portal_web.appointments.upcoming') }}</h2>
    @if(count($upcoming) === 0)
        <p class="pw-muted">{{ __('portal_web.appointments.none_upcoming') }}</p>
    @else
        <ul class="pw-list">
            @foreach($upcoming as $a)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::dateTime($a['starts_at']) }}</strong><span class="pw-chip {{ $a['status'] === 'confirmed' ? 'ok' : '' }}">{{ \App\Support\Portal\Fmt::label('status', $a['status']) }}</span></div>
                    <span class="pw-muted">{{ $a['service'] }}@if($a['animal']) · {{ $a['animal'] }}@endif @if($a['practitioner']) · {{ $a['practitioner'] }}@endif</span>
                    <div class="pw-actions">
                        <a class="mv-btn mv-btn-ghost mv-btn-sm" href="{{ route('portal.appointments.ics', $a['id']) }}">{{ __('portal_web.appointments.calendar') }}</a>
                        <form method="post" action="{{ route('portal.appointments.cancel', $a['id']) }}">@csrf<button class="mv-btn mv-btn-danger mv-btn-sm" type="submit">{{ __('portal_web.appointments.cancel') }}</button></form>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="pw-muted pw-small">{{ __('portal_web.appointments.cancel_rule', ['hours' => $minHours]) }}</p>
    @endif
    <h2>{{ __('portal_web.appointments.past') }}</h2>
    @if(count($past) === 0)
        <p class="pw-muted">{{ __('portal_web.appointments.none_past') }}</p>
    @else
        <ul class="pw-list">
            @foreach($past as $a)
                <li class="pw-item"><div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::dateTime($a['starts_at']) }}</strong><span class="pw-chip">{{ \App\Support\Portal\Fmt::label('status', $a['status']) }}</span></div><span class="pw-muted">{{ $a['service'] }}@if($a['animal']) · {{ $a['animal'] }}@endif</span></li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
