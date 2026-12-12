<x-portal.layout :title="$farm['name']" active="farms">
    <p><a href="{{ route('portal.farms') }}">&larr; {{ __('portal_web.nav.farms') }}</a></p>
    <h1>{{ $farm['name'] }}</h1>
    <p class="pw-muted">{{ trim(($farm['address'] ?? '').' '.($farm['city'] ?? '')) }}</p>

    @php($activeWd = array_filter($withdrawals, fn ($w) => $w['active']))
    @if(count($activeWd) > 0)
        <div class="pw-alert warn" role="status"><strong>{{ trans_choice('portal_web.home.withdrawals_active', count($activeWd), ['count' => count($activeWd)]) }}</strong>
            <div class="pw-small">{{ __('portal_web.withdrawal_note') }}</div></div>
        @foreach($activeWd as $w) @include('portal._withdrawal', ['w' => $w, 'farms' => []]) @endforeach
    @endif

    <h2>{{ __('portal_web.farms.herds') }}</h2>
    <ul class="pw-list">
        @foreach($farm['herds'] as $h)
            <li class="pw-item"><div class="pw-item-head"><strong>{{ $h['name'] }}</strong><span class="pw-chip">{{ $h['head_count'] }}</span></div><span class="pw-muted">{{ $h['species'] }}</span>
                <a href="{{ route('portal.farm', ['id' => $farm['id'], 'herd' => $h['id']]) }}">{{ __('portal_web.farms.show_animals') }}</a></li>
        @endforeach
    </ul>

    <h2>{{ __('portal_web.farms.animals') }}@if($herd) <a class="pw-small" href="{{ route('portal.farm', $farm['id']) }}">({{ __('portal_web.farms.all_herds') }})</a>@endif</h2>
    @if(count($animals) === 0)
        <p class="pw-muted">{{ __('portal_web.farms.no_animals') }}</p>
    @else
        <ul class="pw-list">
            @foreach($animals as $a)
                <li class="pw-item"><div class="pw-item-head"><strong>{{ $a['ear_tag'] }}</strong><span class="pw-chip {{ $a['status'] === 'active' ? 'ok' : '' }}">{{ \App\Support\Portal\Fmt::label('animal_status', $a['status']) }}</span></div>
                    <span class="pw-muted">{{ $a['species'] }}@if($a['herd']) · {{ $a['herd'] }}@endif · {{ \App\Support\Portal\Fmt::label('sex', $a['sex']) }}@if($a['birth_date']) · {{ \App\Support\Portal\Fmt::date($a['birth_date']) }}@endif</span></li>
            @endforeach
        </ul>
    @endif

    <h2>{{ __('portal_web.farms.events') }}</h2>
    @if(count($events) === 0)
        <p class="pw-muted">{{ __('portal_web.farms.no_events') }}</p>
    @else
        <ul class="pw-list">
            @foreach($events as $e)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ $e['title'] }}</strong><span class="pw-chip">{{ \App\Support\Portal\Fmt::label('herd_event', $e['type']) }}</span></div>
                    <span class="pw-muted">{{ \App\Support\Portal\Fmt::date($e['performed_at']) }}@if($e['herd']) · {{ $e['herd'] }}@endif @if($e['ear_tag']) · {{ $e['ear_tag'] }}@endif @if($e['product_name']) · {{ $e['product_name'] }}@endif</span>
                    @if($e['performed_by'])<span class="pw-small pw-muted">{{ $e['performed_by'] }}</span>@endif
                    @if($e['next_due_at'])<span class="pw-small">{{ __('portal_web.health.next') }}: {{ \App\Support\Portal\Fmt::date($e['next_due_at']) }}</span>@endif
                    @if($e['report'])<span class="pw-small">{{ $e['report'] }}</span>@endif
                </li>
            @endforeach
        </ul>
    @endif

    <h2>{{ __('portal_web.farms.repro') }}</h2>
    @if(count($repro) === 0)
        <p class="pw-muted">{{ __('portal_web.farms.no_repro') }}</p>
    @else
        <ul class="pw-list">
            @foreach($repro as $r)
                <li class="pw-item"><div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::label('repro_event', $r['type']) }}@if($r['ear_tag']) · {{ $r['ear_tag'] }}@endif</strong><span class="pw-muted">{{ \App\Support\Portal\Fmt::date($r['event_date']) }}</span></div>
                    @if($r['expected_calving_date'])<span>{{ __('portal_web.farms.expected_calving') }}: <strong>{{ \App\Support\Portal\Fmt::date($r['expected_calving_date']) }}</strong></span>@endif
                    @if($r['outcome'])<span class="pw-muted">{{ $r['outcome'] }}</span>@endif</li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
