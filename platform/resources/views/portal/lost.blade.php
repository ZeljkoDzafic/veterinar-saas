<x-portal.layout :title="__('portal_web.nav.lost')" active="more">
    <h1>{{ __('portal_web.nav.lost') }}</h1>
    <p class="pw-muted">{{ __('portal_web.lost.intro') }}</p>
    @if(count($reports) > 0)
        <ul class="pw-list">
            @foreach($reports as $r)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ $r['animal']['name'] }}</strong><span class="pw-chip {{ $r['status'] === 'active' ? 'warn' : 'ok' }}">{{ \App\Support\Portal\Fmt::label('lost_status', $r['status']) }}</span></div>
                    <span class="pw-muted">{{ \App\Support\Portal\Fmt::date($r['created_at']) }}@if($r['last_seen_area']) · {{ $r['last_seen_area'] }}@endif</span>
                    @if($r['status'] === 'active' && \App\Domain\Pets\LostPetPhotoService::enabled())
                        <div class="pw-card" data-testid="photo-{{ $r['id'] }}">
                            <strong>{{ __('portal_web.lost_photo.title') }}</strong>@if($r['has_photo']) <span class="pw-chip ok">{{ __('portal_web.lost_photo.has') }}</span>@endif
                            <p class="pw-muted pw-small">{{ __('portal_web.lost_photo.help') }}</p>
                            <form method="post" action="{{ route('portal.lost.photo', $r['id']) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="pw-field"><label for="photo-{{ $r['id'] }}">{{ __('portal_web.lost_photo.choose') }}</label><input id="photo-{{ $r['id'] }}" name="photo" type="file" accept="image/jpeg,image/png" required></div>
                                <button class="mv-btn mv-btn-primary mv-btn-sm" type="submit">{{ __('portal_web.lost_photo.upload') }}</button>
                            </form>
                            @if($r['has_photo'])<form method="post" action="{{ route('portal.lost.photo.remove', $r['id']) }}">@csrf @method('DELETE')<button class="mv-btn mv-btn-ghost mv-btn-sm" type="submit">{{ __('portal_web.lost_photo.remove') }}</button></form>@endif
                        </div>
                    @endif
                    @if($r['status'] === 'active')
                        <div class="pw-actions">
                            <form method="post" action="{{ route('portal.lost.resolve', $r['id']) }}">@csrf<input type="hidden" name="status" value="found"><button class="mv-btn mv-btn-primary mv-btn-sm" type="submit">{{ __('portal_web.lost.found') }}</button></form>
                            <form method="post" action="{{ route('portal.lost.resolve', $r['id']) }}">@csrf<input type="hidden" name="status" value="closed"><button class="mv-btn mv-btn-ghost mv-btn-sm" type="submit">{{ __('portal_web.lost.close') }}</button></form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if(count($pets) > 0)
        <h2>{{ __('portal_web.lost.report') }}</h2>
        <form method="post" action="{{ route('portal.lost.store') }}" class="pw-card">
            @csrf
            <div class="pw-field"><label for="animal_id">{{ __('portal_web.appointments.animal') }}</label><select id="animal_id" name="animal_id" required>@foreach($pets as $p)<option value="{{ $p['id'] }}">{{ $p['name'] }}</option>@endforeach</select></div>
            <div class="pw-field"><label for="last_seen_area">{{ __('portal_web.lost.area') }}</label><input id="last_seen_area" name="last_seen_area" type="text" maxlength="160"></div>
            <div class="pw-field"><label for="description">{{ __('portal_web.lost.description') }}</label><textarea id="description" name="description" rows="3" maxlength="1000"></textarea></div>
            <label class="pw-check"><input type="checkbox" name="show_animal_name" value="1"> {{ __('portal_web.lost.show_name') }}</label>
            <p class="pw-muted pw-small">{{ __('portal_web.lost.privacy') }}</p>
            <div class="pw-actions"><button class="mv-btn mv-btn-primary" type="submit">{{ __('portal_web.lost.submit') }}</button></div>
        </form>
    @endif
</x-portal.layout>
