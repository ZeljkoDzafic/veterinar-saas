<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('subscription_payments.title') }}</title>
    <style>body{font-family:system-ui,sans-serif;max-width:40rem;margin:2rem auto;padding:0 1rem;color:#1f2937}dt{color:#6b7280;margin-top:.75rem}dd{margin:0;font-weight:600}code{font-size:1.05em}</style>
</head>
<body>
    <h1>{{ __('subscription_payments.title') }}</h1>

    @if ($session === null)
        <p data-payment-unavailable>{{ __('subscription_payments.unavailable') }}</p>
    @elseif ($session->type === \App\Domain\Billing\SubscriptionPayments\Gateway\CheckoutSession::INSTRUCTIONS)
        <p>{{ __('subscription_payments.manual_intro') }}</p>
        <dl data-payment-instructions>
            @foreach ($session->instructions as $key => $value)
                <dt>{{ __('subscription_payments.instr.'.$key) }}</dt>
                <dd>{{ $value }}</dd>
            @endforeach
        </dl>
        <p>{{ __('subscription_payments.manual_note') }}</p>
    @elseif ($form)
        <form method="post" action="{{ $session->url }}" data-payment-form>
            @foreach ($session->fields as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button type="submit">{{ __('subscription_payments.continue') }}</button>
        </form>
        <p style="font-size:.8rem;color:#777">{{ __('subscription_payments.card_note') }}</p>
    @endif

    <p><a href="{{ route('filament.practice.pages.plan') }}">{{ __('subscription_payments.back') }}</a></p>
</body>
</html>
