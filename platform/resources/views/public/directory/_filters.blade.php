<form class="dir-filters" method="get" action="{{ $action }}">
    <label>{{ __('directory.filter.q') }}<input type="search" name="q" value="{{ $f['q'] ?? '' }}" maxlength="80"></label>
    <label>{{ __('directory.filter.city') }}
        <select name="city"><option value="">{{ __('directory.filter.any') }}</option>
            @foreach($cities as $slug => $name)<option value="{{ $slug }}" @selected(($f['city'] ?? '') === $slug)>{{ $name }}</option>@endforeach
        </select></label>
    <label>{{ __('directory.filter.kind') }}
        <select name="kind"><option value="">{{ __('directory.filter.any') }}</option>
            @foreach(\App\Models\DirectoryProfile::KINDS as $k)<option value="{{ $k }}" @selected(($f['kind'] ?? '') === $k)>{{ __('directory.kind.'.$k) }}</option>@endforeach
        </select></label>
    <label>{{ __('directory.filter.animals') }}
        <select name="animals"><option value="">{{ __('directory.filter.any') }}</option>
            <option value="pets" @selected(($f['animals'] ?? '') === 'pets')>{{ __('directory.tag.pets') }}</option>
            <option value="livestock" @selected(($f['animals'] ?? '') === 'livestock')>{{ __('directory.tag.livestock') }}</option>
        </select></label>
    <label class="dir-check"><input type="checkbox" name="emergency" value="1" @checked(! empty($f['emergency']))> {{ __('directory.filter.emergency') }}</label>
    <label class="dir-check"><input type="checkbox" name="weekend" value="1" @checked(! empty($f['weekend']))> {{ __('directory.filter.weekend') }}</label>
    <button class="dir-btn" type="submit">{{ __('directory.filter.search') }}</button>
</form>
