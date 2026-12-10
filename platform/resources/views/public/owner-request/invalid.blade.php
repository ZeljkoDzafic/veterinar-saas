<x-layouts.public :title="__('privacy.invalid_title')">
    <h1>{{ __('privacy.invalid_title') }}</h1>
    <p>{{ __('privacy.invalid_body') }}</p>
    <a class="btn btn-ghost" href="{{ route('owner-request.form') }}">{{ __('privacy.back') }}</a>
</x-layouts.public>
