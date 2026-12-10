<x-layouts.public :title="__('marketing.unsubscribed_title')">
    <h1>{{ __('marketing.unsubscribed_title') }}</h1>
    <p>{{ $already ? __('marketing.unsubscribed_already') : __('marketing.unsubscribed_body') }}</p>
</x-layouts.public>
