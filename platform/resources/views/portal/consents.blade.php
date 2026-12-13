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

    @if(count($pets) > 0)
        <h3>{{ __('portal_web.share.title') }}</h3>
        <p class="pw-muted pw-small">{{ __('portal_web.share.help') }}</p>
        <form method="post" action="{{ route('portal.consents.share') }}" class="pw-card" data-testid="share-form">
            @csrf
            <div class="pw-field"><label for="share_animal">{{ __('portal_web.share.animal') }}</label><select id="share_animal" name="animal_id" required>@foreach($pets as $p)<option value="{{ $p['id'] }}">{{ $p['name'] }}</option>@endforeach</select></div>
            <div class="pw-field"><label for="share_practice">{{ __('portal_web.share.practice') }}</label><input id="share_practice" name="recipient_practice" type="text" maxlength="120" required value="{{ old('recipient_practice') }}"><span class="pw-muted pw-small">{{ __('portal_web.share.practice_help') }} <a href="{{ url('/imenik') }}">{{ __('portal_web.favorites.directory') }}</a></span></div>
            <fieldset class="pw-field"><legend>{{ __('portal_web.share.categories') }}</legend>
                @foreach($categories as $cat)<label class="pw-check"><input type="checkbox" name="categories[]" value="{{ $cat }}" @checked(in_array($cat, (array) old('categories', ['clinical_record'])))> {{ __('portal_web.share.category.'.$cat) }}</label>@endforeach
            </fieldset>
            <div class="pw-field"><label for="share_purpose">{{ __('portal_web.share.purpose') }}</label><select id="share_purpose" name="purpose" required>@foreach($purposes as $pu)<option value="{{ $pu }}">{{ __('portal_web.share.purposes.'.$pu) }}</option>@endforeach</select></div>
            <div class="pw-field"><label for="share_days">{{ __('portal_web.share.days') }}</label><input id="share_days" name="days" type="number" min="1" max="{{ $maxDays }}" value="{{ old('days', 30) }}" required></div>
            <p class="pw-muted pw-small">{{ __('portal_web.share.note') }}</p>
            <div class="pw-actions"><button class="mv-btn mv-btn-primary" type="submit">{{ __('portal_web.share.submit') }}</button></div>
        </form>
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
