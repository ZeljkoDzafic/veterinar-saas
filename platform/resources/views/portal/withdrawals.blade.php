<x-portal.layout :title="__('portal_web.nav.withdrawals')" active="more">
    <h1>{{ __('portal_web.nav.withdrawals') }}</h1>
    <div class="pw-alert warn"><strong>{{ __('portal_web.withdrawals.note_title') }}</strong> {{ $disclaimer }}</div>
    <p>
        @if($all)<a href="{{ route('portal.withdrawals') }}">{{ __('portal_web.withdrawals.only_active') }}</a>@else<a href="{{ route('portal.withdrawals', ['all' => 1]) }}">{{ __('portal_web.withdrawals.show_all') }}</a>@endif
    </p>
    @if(count($rows) === 0)
        <p class="pw-muted">{{ $all ? __('portal_web.withdrawals.none') : __('portal_web.withdrawals.none_active') }}</p>
    @else
        @foreach($rows as $w) @include('portal._withdrawal', ['w' => $w]) @endforeach
    @endif
</x-portal.layout>
