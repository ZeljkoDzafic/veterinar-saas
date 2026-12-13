<x-portal.layout :title="__('deposits.portal.title')" active="more">
    <h1>{{ __('deposits.portal.title') }}</h1>
    <p class="pw-muted">{{ __('deposits.portal.intro') }}</p>

    <h2>{{ __('deposits.portal.deposits') }}</h2>
    @if(count($deposits) === 0)
        <p class="pw-muted">{{ __('deposits.portal.none_deposits') }}</p>
    @else
        <ul class="pw-list">
            @foreach($deposits as $d)
                <li class="pw-item" data-testid="deposit-{{ $d['id'] }}">
                    <div class="pw-item-head"><strong>{{ $d['amount'] }} {{ $d['currency'] }}</strong><span class="pw-chip {{ in_array($d['status'], ['paid', 'applied'], true) ? 'ok' : '' }}">{{ __('deposits.statuses.'.$d['status']) }}</span></div>
                    <span class="pw-muted">@if($d['service']){{ $d['service'] }} · @endif @if($d['starts_at']){{ \App\Support\Portal\Fmt::dateTime($d['starts_at']) }}@endif</span>
                    @if($d['status'] === 'pending')<span class="pw-muted pw-small">{{ __('deposits.portal.pay_until', ['when' => \App\Support\Portal\Fmt::dateTime($d['due_at'])]) }} {{ __('deposits.portal.pay_at_reception') }}</span>@endif
                    @if($d['refund_amount'])<span class="pw-muted pw-small">{{ __('deposits.portal.refunded', ['amount' => $d['refund_amount'].' '.$d['currency']]) }}</span>@endif
                </li>
            @endforeach
        </ul>
    @endif

    <h2>{{ __('deposits.portal.packages') }}</h2>
    @if(count($packages) === 0)
        <p class="pw-muted">{{ __('deposits.portal.none_packages') }}</p>
    @else
        <ul class="pw-list">
            @foreach($packages as $p)
                <li class="pw-item" data-testid="package-{{ $p['id'] }}">
                    <div class="pw-item-head"><strong>{{ $p['name'] }}</strong><span class="pw-chip {{ $p['status'] === 'active' ? 'ok' : '' }}">{{ __('packages.statuses.'.$p['status']) }}</span></div>
                    <span class="pw-muted">{{ __('deposits.portal.sessions', ['used' => $p['sessions_used'], 'total' => $p['sessions_total'], 'left' => $p['sessions_left']]) }}@if($p['expires_at']) · {{ __('deposits.portal.expires', ['when' => \App\Support\Portal\Fmt::dateTime($p['expires_at'])]) }}@endif</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
