<x-layouts.public :title="__('privacy.scheduled_title')">
    <h1>{{ __('privacy.scheduled_title') }}</h1>
    <p>{{ __('privacy.scheduled_body', ['date' => $date]) }}</p>
    <form method="POST" action="{{ $cancelUrl }}">
        @csrf
        <button class="btn btn-ghost" type="submit">{{ __('privacy.cancel_button') }}</button>
    </form>
</x-layouts.public>
