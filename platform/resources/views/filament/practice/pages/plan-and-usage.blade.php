<x-filament-panels::page>
    @php($s = $this->summary())
    @php($ai = $this->ai())

    <p>{{ __('plans.intro') }}</p>

    @unless ($s['enforced'])
        <p data-testid="plan-not-enforced"><strong>{{ __('plans.not_enforced') }}</strong></p>
    @endunless

    <section data-testid="plan-summary">
        <h3 class="font-semibold">{{ __('plans.plan') }}: {{ $s['label'] }}</h3>
        <p>{{ __('plans.status') }}: {{ __('plans.statuses.'.$s['status']) }}@if ($s['ends_at']) ({{ __('plans.ends') }} {{ $s['ends_at']->format('d.m.Y.') }})@endif</p>
        @if ($s['example'])<p>{{ __('plans.example') }}</p>@endif
        @if ($s['group_owner'])<p>{{ __('plans.group_owner') }}</p>@endif
    </section>


    <section data-testid="plan-pay">
        @if (session('subscription_payment_returned') === 'success')
            <p><strong>{{ __('subscription_payments.returned_success') }}</strong></p>
        @elseif (session('subscription_payment_returned') === 'cancelled')
            <p>{{ __('subscription_payments.returned_cancelled') }}</p>
        @endif
        @if (session('subscription_payment_unavailable'))
            <p data-testid="plan-pay-unavailable">{{ __('subscription_payments.pay_unavailable') }}</p>
        @endif
        @foreach ($this->payablePlans() as $planCode => $label)
            <a class="fi-btn" data-testid="plan-pay-{{ $planCode }}" href="{{ route('billing.payments.start', ['plan' => $planCode]) }}">{{ __('subscription_payments.pay') }}: {{ $label }}</a>
        @endforeach
    </section>

    <section data-testid="plan-usage">
        <h3 class="font-semibold">{{ __('plans.usage') }}</h3>
        <table class="w-full text-sm">
            <thead><tr><th class="text-left">&nbsp;</th><th class="text-left">{{ __('plans.used') }}</th><th class="text-left">{{ __('plans.limit') }}</th></tr></thead>
            <tbody>
            @foreach ($s['limits'] as $key => $limit)
                <tr data-testid="usage-{{ $key }}">
                    <td class="py-1">{{ __('plans.limits.'.$key) }}</td>
                    <td>{{ $s['usage'][$key] ?? 0 }}</td>
                    <td>{{ $limit === null ? __('plans.unlimited') : $limit }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section data-testid="plan-features">
        <h3 class="font-semibold">{{ __('plans.features_title') }}</h3>
        <ul>
            @foreach ($s['entitlements'] as $feature => $included)
                <li data-testid="feature-{{ $feature }}">{{ __('plans.features.'.$feature) }}: {{ $included ? __('plans.included') : __('plans.not_included') }}</li>
            @endforeach
        </ul>
    </section>

    <section data-testid="plan-ai">
        <h3 class="font-semibold">{{ __('plans.ai.title') }}</h3>
        <p>{{ __('plans.ai.help') }}</p>
        @if (! $ai['platform_on'])
            <p>{{ __('plans.ai.platform_off') }}</p>
        @elseif (! $ai['in_plan'])
            <p>{{ __('plans.ai.not_in_plan') }}</p>
        @else
            <label>
                <input type="checkbox" wire:click="toggleAi" @checked($ai['enabled'])>
                {{ __('plans.ai.switch') }}
            </label>
        @endif
        <p>{{ __('plans.ai.usage_today') }}: {{ $ai['today']['requests'] }}@if ($ai['daily_limit'] > 0) / {{ $ai['daily_limit'] }} ({{ __('plans.ai.daily_limit') }})@endif</p>
    </section>
</x-filament-panels::page>
