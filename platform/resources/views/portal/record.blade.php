<x-portal.layout :title="__('portal_web.record.title')" active="pets">
    @if(! empty($record['animal']['id']))<p><a href="{{ route('portal.pet', $record['animal']['id']) }}">&larr; {{ $record['animal']['name'] }}</a></p>@endif
    <h1>{{ __('portal_web.record.title') }}</h1>
    <p class="pw-muted">{{ \App\Support\Portal\Fmt::label('record_type', $record['type']) }} · {{ __('portal_web.record.signed') }} {{ \App\Support\Portal\Fmt::dateTime($record['signed_at']) }}</p>
    @foreach(['subjective', 'objective', 'assessment', 'plan'] as $part)
        @if(! empty($record[$part]))
            <div class="pw-card"><h2>{{ __('portal_web.record.'.$part) }}</h2><p>{!! nl2br(e(is_array($record[$part]) ? json_encode($record[$part], JSON_UNESCAPED_UNICODE) : $record[$part])) !!}</p></div>
        @endif
    @endforeach
    <p class="pw-disclaimer">{{ __('portal_web.record.disclaimer') }}</p>
</x-portal.layout>
