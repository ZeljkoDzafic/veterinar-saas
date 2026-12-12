<article class="pw-card pw-wd @if($w['active']) active @endif">
    <div class="pw-item-head">
        <h3>{{ $w['product_name'] }}@if(isset($farms[$w['farm_id'] ?? null])) <span class="pw-muted">· {{ $farms[$w['farm_id']] }}</span>@endif</h3>
        <span class="pw-chip {{ $w['active'] ? 'warn' : 'ok' }}">{{ $w['active'] ? __('portal_web.withdrawals.active') : __('portal_web.withdrawals.expired') }}</span>
    </div>
    <p class="pw-muted pw-small">{{ __('portal_web.withdrawals.administered') }}: {{ \App\Support\Portal\Fmt::date($w['administered_at']) }}</p>
    <ul class="pw-wd-lines">
        @foreach(['meat', 'milk', 'eggs'] as $kind)
            @if($w[$kind])
                <li>
                    <span>{{ __('portal_web.withdrawals.'.$kind) }}: {{ __('portal_web.withdrawals.until') }} <strong>{{ \App\Support\Portal\Fmt::date($w[$kind]['until']) }}</strong></span>
                    @if($w[$kind]['active'])<span class="pw-wd-days">{{ trans_choice('portal_web.withdrawals.days_left', $w[$kind]['days_left'], ['count' => $w[$kind]['days_left']]) }}</span>@else<span>{{ __('portal_web.withdrawals.over') }}</span>@endif
                </li>
            @endif
        @endforeach
    </ul>
    @if(! ($w['rule_version_verified'] ?? true))<p class="pw-small">{{ __('portal_web.withdrawals.unverified') }}</p>@endif
    @if(! empty($w['notes']))<p class="pw-small">{{ $w['notes'] }}</p>@endif
</article>
