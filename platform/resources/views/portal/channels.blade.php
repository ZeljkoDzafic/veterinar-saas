<x-portal.layout :title="__('messaging.owner.title')" active="more">
    <h1>{{ __('messaging.owner.title') }}</h1>
    <p class="pw-muted">{{ __('messaging.owner.intro') }}</p>

    @if(session('channel_link'))
        @php($cl = session('channel_link'))
        <div class="pw-card" data-testid="channel-link">
            <strong>{{ __('messaging.names.'.$cl['channel']) }}</strong>
            <p class="pw-muted">{{ __('messaging.owner.open_link') }}</p>
            <p><a class="mv-btn mv-btn-primary" href="{{ $cl['deep_link'] }}" rel="noopener noreferrer" target="_blank">{{ __('messaging.owner.link') }}: {{ __('messaging.names.'.$cl['channel']) }}</a></p>
            <p class="pw-muted pw-small">{{ __('messaging.owner.pending', ['when' => \App\Support\Portal\Fmt::dateTime($cl['expires_at'])]) }}</p>
        </div>
    @endif

    @if(collect($channels)->where('available', true)->isEmpty() && collect($channels)->where('linked', true)->isEmpty())
        <p class="pw-muted">{{ __('messaging.owner.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($channels as $c)
                @continue(! $c['available'] && ! $c['linked'])
                <li class="pw-item" data-testid="channel-{{ $c['channel'] }}">
                    <div class="pw-item-head"><strong>{{ __('messaging.names.'.$c['channel']) }}</strong><span class="pw-chip {{ $c['linked'] ? 'ok' : '' }}">{{ $c['linked'] ? __('messaging.owner.linked') : __('messaging.owner.not_linked') }}</span></div>
                    <div class="pw-actions">
                        @if(! $c['linked'] && $c['available'])
                            <form method="post" action="{{ route('portal.channels.link', $c['channel']) }}">@csrf<button class="mv-btn mv-btn-primary mv-btn-sm" type="submit">{{ __('messaging.owner.link') }}</button></form>
                        @endif
                        @if($c['linked'] || $c['pending_until'])
                            <form method="post" action="{{ route('portal.channels.unlink', $c['channel']) }}">@csrf @method('DELETE')<button class="mv-btn mv-btn-danger mv-btn-sm" type="submit">{{ __('messaging.owner.unlink') }}</button></form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
