<x-portal.layout :title="__('portal_web.nav.home')" active="home">
    <h1>{{ __('portal_web.home.greeting', ['name' => $portalOwner->first_name]) }}</h1>

    @include('portal._install')

    @php($activeWd = array_filter($withdrawals, fn ($w) => $w['active']))
    @if(count($activeWd) > 0)
        <div class="pw-alert warn" role="status">
            <strong>{{ trans_choice('portal_web.home.withdrawals_active', count($activeWd), ['count' => count($activeWd)]) }}</strong>
            <a href="{{ route('portal.withdrawals') }}">{{ __('portal_web.home.see_withdrawals') }}</a>
            <div class="pw-small">{{ __('portal_web.withdrawal_note') }}</div>
        </div>
    @endif

    @if($unread > 0)
        <div class="pw-alert"><a href="{{ route('portal.notifications') }}">{{ trans_choice('portal_web.home.unread', $unread, ['count' => $unread]) }}</a></div>
    @endif

    @if(count($pets) > 0)
        <div class="pw-section-head"><h2>{{ __('portal_web.nav.pets') }}</h2><a href="{{ route('portal.pets') }}">{{ __('portal_web.see_all') }}</a></div>
        <div class="pw-cards">@foreach($pets as $pet) @include('portal._pet-card', ['pet' => $pet]) @endforeach</div>
    @endif

    @if(count($farms) > 0)
        <div class="pw-section-head"><h2>{{ __('portal_web.nav.farms') }}</h2><a href="{{ route('portal.farms') }}">{{ __('portal_web.see_all') }}</a></div>
        <ul class="pw-list">
            @foreach($farms as $f)
                <li><a class="pw-item" href="{{ route('portal.farm', $f['id']) }}"><strong>{{ $f['name'] }}</strong><span class="pw-muted">{{ trans_choice('portal_web.farms.herds_count', count($f['herds']), ['count' => count($f['herds'])]) }}@if($f['city']) · {{ $f['city'] }}@endif</span></a></li>
            @endforeach
        </ul>
    @endif

    <div class="pw-section-head"><h2>{{ __('portal_web.nav.appointments') }}</h2><a href="{{ route('portal.appointments') }}">{{ __('portal_web.see_all') }}</a></div>
    @if(count($appointments) === 0)
        <p class="pw-muted">{{ __('portal_web.appointments.none_upcoming') }}</p>
    @else
        <ul class="pw-list">
            @foreach($appointments as $a)
                <li class="pw-item"><div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::dateTime($a['starts_at']) }}</strong><span class="pw-chip {{ $a['status'] === 'confirmed' ? 'ok' : '' }}">{{ \App\Support\Portal\Fmt::label('status', $a['status']) }}</span></div><span class="pw-muted">{{ $a['service'] }}@if($a['animal']) · {{ $a['animal'] }}@endif</span></li>
            @endforeach
        </ul>
    @endif
    <p><a class="mv-btn mv-btn-primary mv-btn-sm" href="{{ route('portal.booking') }}">{{ __('portal_web.appointments.book') }}</a></p>

    <div class="pw-section-head"><h2>{{ __('portal_web.nav.reminders') }}</h2><a href="{{ route('portal.reminders') }}">{{ __('portal_web.see_all') }}</a></div>
    @include('portal._reminders', ['items' => $reminders])

    @if(count($samples) > 0)
        <div class="pw-section-head"><h2>{{ __('portal_web.nav.samples') }}</h2><a href="{{ route('portal.samples') }}">{{ __('portal_web.see_all') }}</a></div>
        <ul class="pw-list">
            @foreach($samples as $s)
                <li><a class="pw-item" href="{{ route('portal.sample', $s['id']) }}"><div class="pw-item-head"><strong>{{ $s['sample_code'] }} · {{ $s['sample_type'] }}</strong><span class="pw-chip {{ $s['status'] === 'completed' ? 'ok' : '' }}">{{ \App\Support\Portal\Fmt::label('sample_status', $s['status']) }}</span></div><span class="pw-muted">{{ \App\Support\Portal\Fmt::date($s['collected_at']) }}@if($s['subject']) · {{ $s['subject'] }}@endif</span></a></li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
