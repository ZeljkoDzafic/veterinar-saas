<x-layouts.public :title="__('privacy.sent_title')">
    <h1>{{ __('privacy.sent_title') }}</h1>
    <p>{{ __('privacy.sent_body', ['hours' => config('privacy.request_link_ttl_hours')]) }}</p>
    <a class="btn btn-ghost" href="{{ route('owner-request.form') }}">{{ __('privacy.back') }}</a>
</x-layouts.public>
