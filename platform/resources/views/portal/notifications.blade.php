<x-portal.layout :title="__('portal_web.nav.notifications')" active="more">
    <h1>{{ __('portal_web.nav.notifications') }}</h1>
    @if(count($notifications) === 0)
        <p class="pw-muted">{{ __('portal_web.notifications.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($notifications as $n)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ $n['title'] }}</strong>@if(! $n['read_at'])<span class="pw-chip warn">{{ __('portal_web.notifications.new') }}</span>@endif</div>
                    <span>{{ $n['body'] }}</span>
                    <span class="pw-muted pw-small">{{ \App\Support\Portal\Fmt::dateTime($n['created_at']) }}</span>
                    <div class="pw-actions">
                        @if(! empty($n['data']['sample_id']))<a class="mv-btn mv-btn-ghost mv-btn-sm" href="{{ route('portal.sample', $n['data']['sample_id']) }}">{{ __('portal_web.notifications.open_sample') }}</a>@endif
                        @if(! $n['read_at'])<form method="post" action="{{ route('portal.notifications.read', $n['id']) }}">@csrf<button class="mv-btn mv-btn-ghost mv-btn-sm" type="submit">{{ __('portal_web.notifications.mark_read') }}</button></form>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
