<x-portal.layout :title="__('portal_web.nav.consents')" active="more">
    <h1>{{ __('portal_web.nav.consents') }}</h1>
    <p class="pw-muted">{{ __('portal_web.consents.intro') }}</p>

    <h2>{{ __('portal_web.consents.sharing') }}</h2>
    @if(count($consents) === 0)
        <p class="pw-muted">{{ __('portal_web.consents.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($consents as $c)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::label('consent_purpose', $c['purpose']) }}@if($c['animal']) · {{ $c['animal'] }}@endif</strong><span class="pw-chip {{ $c['is_active'] ? 'ok' : '' }}">{{ $c['is_active'] ? __('portal_web.consents.active') : \App\Support\Portal\Fmt::label('consent_status', $c['status']) }}</span></div>
                    <span class="pw-muted">{{ __('portal_web.consents.granted') }} {{ \App\Support\Portal\Fmt::date($c['granted_at']) }}@if($c['expires_at']) · {{ __('portal_web.consents.expires') }} {{ \App\Support\Portal\Fmt::date($c['expires_at']) }}@endif</span>
                    @if($c['is_active'])<form method="post" action="{{ route('portal.consents.revoke', $c['id']) }}">@csrf<button class="mv-btn mv-btn-danger mv-btn-sm" type="submit">{{ __('portal_web.consents.revoke') }}</button></form>@endif
                </li>
            @endforeach
        </ul>
    @endif

    @if(count($requests) > 0)
        <h2>{{ __('portal_web.consents.requests') }}</h2>
        <ul class="pw-list">
            @foreach($requests as $r)
                <li class="pw-item"><div class="pw-item-head"><strong>{{ $r['from_organization'] }}</strong><span class="pw-chip">{{ \App\Support\Portal\Fmt::label('consent_status', $r['status']) }}</span></div><span class="pw-muted">{{ $r['animal'] }} · {{ \App\Support\Portal\Fmt::date($r['requested_at']) }}</span></li>
            @endforeach
        </ul>
    @endif

    <h2>{{ __('portal_web.consents.marketing') }}</h2>
    <p class="pw-muted">{{ __('portal_web.consents.marketing_help') }}</p>
    <ul class="pw-list">
        @foreach($marketing as $m)
            <li class="pw-item">
                <div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::label('marketing_purpose', $m['purpose']) }}</strong><span class="pw-chip {{ $m['granted'] ? 'ok' : '' }}">{{ $m['granted'] ? __('portal_web.consents.on') : __('portal_web.consents.off') }}</span></div>
                <form method="post" action="{{ route('portal.consents.marketing', $m['purpose']) }}">
                    @csrf
                    <input type="hidden" name="grant" value="{{ $m['granted'] ? 0 : 1 }}">
                    <button class="mv-btn mv-btn-ghost mv-btn-sm" type="submit">{{ $m['granted'] ? __('portal_web.consents.turn_off') : __('portal_web.consents.turn_on') }}</button>
                </form>
            </li>
        @endforeach
    </ul>
</x-portal.layout>
