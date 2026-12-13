<x-portal.layout :title="$pet['name']" active="pets">
    <p><a href="{{ route('portal.pets') }}">&larr; {{ __('portal_web.nav.pets') }}</a></p>
    @include('portal._pet-card', ['pet' => $pet])

    <div class="pw-card">
        <dl class="pw-kv">
            <div><dt>{{ __('portal_web.pet.species') }}</dt><dd>{{ $pet['species'] ?: '-' }}</dd></div>
            <div><dt>{{ __('portal_web.pet.breed') }}</dt><dd>{{ $pet['breed'] ?: '-' }}</dd></div>
            <div><dt>{{ __('portal_web.pet.sex') }}</dt><dd>{{ \App\Support\Portal\Fmt::label('sex', $pet['sex']) }}</dd></div>
            <div><dt>{{ __('portal_web.pet.weight') }}</dt><dd>{{ $pet['weight_kg'] ? $pet['weight_kg'].' kg' : '-' }}</dd></div>
            <div><dt>{{ __('portal_web.pet.passport') }}</dt><dd>{{ $pet['passport_number'] ?: '-' }}</dd></div>
            <div><dt>{{ __('portal_web.pet.sterilized') }}</dt><dd>{{ $pet['is_sterilized'] ? __('portal_web.yes') : __('portal_web.no') }}</dd></div>
        </dl>
        @if(! empty($pet['allergies']))
            <p><strong>{{ __('portal_web.pet.allergies') }}:</strong> @foreach($pet['allergies'] as $al)<span class="pw-tag">{{ $al['allergen'] }}</span>@endforeach</p>
        @endif
    </div>

    <h2>{{ __('portal_web.health.vaccinations') }}</h2>
    @include('portal._vaccinations', ['rows' => $vaccinations])

    <h2>{{ __('portal_web.health.dewormings') }}</h2>
    @include('portal._dewormings', ['rows' => $dewormings])

    @if(count($medications) > 0)
        <h2>{{ __('portal_web.health.medications') }}</h2>
        @include('portal._medications', ['rows' => $medications])
    @endif

    @if(! empty($pet['weights']))
        <h2>{{ __('portal_web.pet.weights') }}</h2>
        <ul class="pw-list">
            @foreach(array_reverse($pet['weights']) as $w)<li class="pw-item"><div class="pw-item-head"><span>{{ \App\Support\Portal\Fmt::date($w['measured_at']) }}</span><strong>{{ $w['weight_kg'] }} kg</strong></div></li>@endforeach
        </ul>
    @endif

    <h2>{{ __('portal_web.pet.visits') }}</h2>
    @if(count($encounters) === 0)
        <p class="pw-muted">{{ __('portal_web.pet.no_visits') }}</p>
    @else
        <ul class="pw-list">
            @foreach($encounters as $e)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ \App\Support\Portal\Fmt::dateTime($e['started_at']) }}</strong><span class="pw-chip">{{ \App\Support\Portal\Fmt::label('encounter_type', $e['type']) }}</span></div>
                    @if($e['practitioner'])<span class="pw-muted">{{ $e['practitioner'] }}</span>@endif
                    @foreach($e['records'] as $r)<a href="{{ route('portal.record', $r['id']) }}">{{ __('portal_web.pet.open_record') }} ({{ \App\Support\Portal\Fmt::date($r['signed_at']) }})</a>@endforeach
                </li>
            @endforeach
        </ul>
    @endif

    <h2>{{ __('owner_pet.title') }}</h2>
    <div class="pw-card">
        <p class="pw-muted">{{ __('owner_pet.help') }}</p>
        @if(! empty($ownerProfile['has_photo']))
            <p><img src="{{ route('portal.pet.photo.show', $pet['id']) }}" alt="" width="160" style="max-width:100%;border-radius:12px"></p>
        @endif
        <form method="post" action="{{ route('portal.pet.owner', $pet['id']) }}">
            @csrf
            <label>{{ __('owner_pet.display_name') }}<input type="text" name="display_name" maxlength="80" value="{{ old('display_name', $ownerProfile['display_name'] ?? '') }}"></label>
            <label>{{ __('owner_pet.owner_notes') }}<textarea name="owner_notes" rows="3" maxlength="1000">{{ old('owner_notes', $ownerProfile['owner_notes'] ?? '') }}</textarea></label>
            <label>{{ __('owner_pet.contact') }}
                <select name="channel">
                    @foreach(\App\Domain\Pets\OwnerPetProfileService::CHANNELS as $ch)
                        <option value="{{ $ch }}" @selected(($ownerProfile['contact_preferences']['channel'] ?? 'any') === $ch)>{{ __('owner_pet.channels.'.$ch) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="pw-check"><input type="checkbox" name="reminders" value="1" @checked($ownerProfile['contact_preferences']['reminders'] ?? true)> {{ __('owner_pet.reminders') }}</label>
            <div class="pw-actions"><button class="mv-btn mv-btn-primary mv-btn-sm">{{ __('owner_pet.save') }}</button></div>
        </form>
        <form method="post" action="{{ route('portal.pet.photo', $pet['id']) }}" enctype="multipart/form-data">
            @csrf
            <label>{{ __('owner_pet.photo_label') }}<input type="file" name="photo" required accept="image/jpeg,image/png"></label>
            <div class="pw-actions">
                <button class="mv-btn mv-btn-ghost mv-btn-sm">{{ __('owner_pet.save') }}</button>
            </div>
        </form>
        @if(! empty($ownerProfile['has_photo']))
            <form method="post" action="{{ route('portal.pet.photo', $pet['id']) }}">@csrf<input type="hidden" name="remove" value="1"><div class="pw-actions"><button class="mv-btn mv-btn-danger mv-btn-sm">{{ __('owner_pet.photo_remove') }}</button></div></form>
        @endif
    </div>

    <h2>{{ __('portal_web.pet.qr_title') }}</h2>
    <div class="pw-card">
        <p class="pw-muted">{{ __('portal_web.pet.qr_help') }}</p>
        @if(! empty($profile['enabled']))
            <div class="pw-qr">{!! $profile['qr_svg'] !!}</div>
            <p class="pw-small">{{ $profile['url'] }}</p>
            <div class="pw-actions">
                <form method="post" action="{{ route('portal.pet.profile', $pet['id']) }}">@csrf<input type="hidden" name="action" value="rotate"><button class="mv-btn mv-btn-ghost mv-btn-sm">{{ __('portal_web.pet.qr_rotate') }}</button></form>
                <form method="post" action="{{ route('portal.pet.profile', $pet['id']) }}">@csrf<input type="hidden" name="action" value="disable"><button class="mv-btn mv-btn-danger mv-btn-sm">{{ __('portal_web.pet.qr_disable') }}</button></form>
            </div>
        @else
            <form method="post" action="{{ route('portal.pet.profile', $pet['id']) }}">
                @csrf<input type="hidden" name="action" value="enable">
                <label class="pw-check"><input type="checkbox" name="show_name" value="1"> {{ __('portal_web.pet.qr_show_name') }}</label>
                <label class="pw-check"><input type="checkbox" name="show_microchip" value="1"> {{ __('portal_web.pet.qr_show_chip') }}</label>
                <div class="pw-actions"><button class="mv-btn mv-btn-primary mv-btn-sm">{{ __('portal_web.pet.qr_enable') }}</button></div>
            </form>
        @endif
    </div>
</x-portal.layout>
