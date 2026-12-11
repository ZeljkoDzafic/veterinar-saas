<x-layouts.public :title="__('mobile.qr.page_title')">
    <h1>{{ __('mobile.qr.page_title') }}</h1>
    <p>{{ __('mobile.qr.page_intro') }}</p>

    <dl>
        @isset($pet['pet']['name'])
            <dt>{{ __('mobile.qr.name') }}</dt><dd>{{ $pet['pet']['name'] }}</dd>
        @endisset
        <dt>{{ __('mobile.qr.species') }}</dt><dd>{{ $pet['pet']['species_name'] ?? '—' }}</dd>
        @if (! empty($pet['pet']['breed']))
            <dt>{{ __('mobile.qr.breed') }}</dt><dd>{{ $pet['pet']['breed'] }}</dd>
        @endif
        @if (! empty($pet['pet']['color']))
            <dt>{{ __('mobile.qr.color') }}</dt><dd>{{ $pet['pet']['color'] }}</dd>
        @endif
        @isset($pet['pet']['microchip'])
            <dt>{{ __('mobile.qr.microchip') }}</dt><dd>{{ $pet['pet']['microchip'] }}</dd>
        @endisset
    </dl>

    @if (! empty($pet['contact']))
        <h2>{{ __('mobile.qr.contact_title') }}</h2>
        <p>{{ __('mobile.qr.contact_help') }}</p>
        <p><strong>{{ $pet['contact']['name'] }}</strong>@if ($pet['contact']['city']), {{ $pet['contact']['city'] }}@endif
            @if ($pet['contact']['phone'])<br><a href="tel:{{ $pet['contact']['phone'] }}">{{ $pet['contact']['phone'] }}</a>@endif</p>
    @endif
</x-layouts.public>
