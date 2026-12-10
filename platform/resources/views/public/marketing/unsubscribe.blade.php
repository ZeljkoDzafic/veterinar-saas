<x-layouts.public :title="__('marketing.unsub_title')">
    <h1>{{ __('marketing.unsub_title') }}</h1>
    <p>{{ __('marketing.unsub_body') }}</p>
    <form method="POST" action="{{ request()->fullUrl() }}">
        @csrf
        <button class="btn" type="submit">{{ __('marketing.unsub_button') }}</button>
    </form>
</x-layouts.public>
