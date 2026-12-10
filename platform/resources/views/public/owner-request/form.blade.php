<x-layouts.public :title="__('privacy.title')">
    <h1>{{ __('privacy.title') }}</h1>
    <p>{{ __('privacy.intro') }}</p>
    <form method="POST" action="{{ route('owner-request.submit') }}">
        @csrf
        <label for="email">{{ __('privacy.label_email') }}</label>
        <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}">
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label>{{ __('privacy.label_kind') }}</label>
        <label class="choice"><input type="radio" name="kind" value="export" @checked(old('kind', 'export') === 'export')> {{ __('privacy.kind_export') }}</label>
        <label class="choice"><input type="radio" name="kind" value="delete" @checked(old('kind') === 'delete')> {{ __('privacy.kind_delete') }}</label>
        @error('kind')<p class="error">{{ $message }}</p>@enderror
        <button class="btn" type="submit">{{ __('privacy.submit') }}</button>
    </form>
</x-layouts.public>
