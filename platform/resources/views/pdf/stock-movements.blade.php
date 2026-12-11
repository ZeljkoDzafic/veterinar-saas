<!doctype html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <title>{{ __('reports.stock.title') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 14px 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        td, th { border: 1px solid #d1d5db; padding: 3px 5px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .num { text-align: right; }
        .muted { color: #6b7280; font-size: 8px; }
    </style>
</head>
<body>
    <h1>{{ $organization->name }} &mdash; {{ __('reports.stock.title') }}</h1>
    <p class="muted">
        @if($from || $to) {{ __('reports.stock.period') }}: {{ $from ?? '…' }} &ndash; {{ $to ?? '…' }} &middot; @endif
        {{ __('reports.generated') }} {{ $generated_at }}
    </p>

    <table>
        <tr>
            <th>{{ __('reports.stock.when') }}</th><th>{{ __('reports.stock.type') }}</th><th>{{ __('reports.stock.item') }}</th>
            <th>{{ __('reports.stock.batch') }}</th><th>{{ __('reports.stock.expiry') }}</th><th class="num">{{ __('reports.stock.quantity') }}</th>
            <th>{{ __('reports.stock.from') }}</th><th>{{ __('reports.stock.to') }}</th><th>{{ __('reports.stock.by') }}</th><th>{{ __('reports.stock.reason') }}</th>
        </tr>
        @forelse($rows as $r)
            <tr>
                <td>{{ $r['occurred_at'] }}</td>
                <td>{{ __('inventory.movement_types.'.$r['type']) }}</td>
                <td>{{ $r['item'] }}</td>
                <td>{{ $r['batch_number'] }}</td>
                <td>{{ $r['expiry_date'] }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($r['quantity'], 3, '.', ''), '0'), '.') }} {{ $r['unit'] }}</td>
                <td>{{ $r['source'] }}</td>
                <td>{{ $r['destination'] }}</td>
                <td>{{ $r['performed_by'] }}</td>
                <td>{{ $r['reason'] }}</td>
            </tr>
        @empty
            <tr><td colspan="10">{{ __('reports.stock.empty') }}</td></tr>
        @endforelse
    </table>
    @if($truncated)
        <p class="muted">{{ __('reports.stock.truncated', ['max' => \App\Domain\Inventory\StockMovementReport::MAX_ROWS]) }}</p>
    @endif

    @if(count($consumption))
        <h2>{{ __('reports.stock.consumption_by_user') }}</h2>
        <table>
            <tr><th>{{ __('reports.stock.by') }}</th><th>{{ __('reports.stock.item') }}</th><th class="num">{{ __('reports.stock.quantity') }}</th></tr>
            @foreach($consumption as $c)
                <tr><td>{{ $c['performed_by'] }}</td><td>{{ $c['item'] }}</td><td class="num">{{ rtrim(rtrim(number_format($c['quantity'], 3, '.', ''), '0'), '.') }} {{ $c['unit'] }}</td></tr>
            @endforeach
        </table>
    @endif
</body>
</html>
