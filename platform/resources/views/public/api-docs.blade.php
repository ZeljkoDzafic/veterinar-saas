<x-layouts.public :title="__('api.docs_title')" :wide="true">
    <h1>{{ __('api.docs_title') }}</h1>
    <p>{{ __('api.docs_intro') }}</p>
    <p>{{ __('api.docs_auth') }}</p>
    <p><a href="{{ route('public.api-docs.contract') }}">{{ __('api.docs_raw') }}</a></p>

    @foreach ($groups as $tag => $operations)
        <h2>{{ $tag }}</h2>
        @foreach ($operations as $op)
            <div class="op" data-operation="{{ $op['method'] }} {{ $op['path'] }}">
                <code><strong>{{ strtoupper($op['method']) }}</strong> {{ $op['path'] }}</code>
                <span class="badge">{{ $op['secured'] ? __('api.docs_secured') : __('api.docs_open') }}</span>
                @if ($op['planned'])<span class="badge">{{ __('api.docs_planned') }}</span>@endif
                @if ($op['summary'] !== '')<p>{{ $op['summary'] }}</p>@endif
            </div>
        @endforeach
    @endforeach
</x-layouts.public>
