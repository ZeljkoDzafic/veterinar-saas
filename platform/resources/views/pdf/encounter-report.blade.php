<!doctype html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <title>{{ __('reports.encounter.title') }} #{{ $d['encounter']['id'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 16px 0 4px; border-bottom: 1px solid #d1d5db; padding-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        td, th { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .muted { color: #6b7280; font-size: 9px; }
        .pre { white-space: pre-wrap; }
    </style>
</head>
<body>
    <h1>{{ $d['organization']['name'] }} &mdash; {{ __('reports.encounter.title') }}</h1>
    <p class="muted">{{ $d['organization']['address'] }} @if($d['organization']['phone']) &middot; {{ $d['organization']['phone'] }} @endif
        &middot; {{ __('reports.generated') }} {{ $d['generated_at'] }}</p>

    <table>
        <tr><th>{{ __('reports.encounter.animal') }}</th><td>{{ $d['animal']['name'] }} ({{ $d['animal']['species'] }}@if($d['animal']['breed']), {{ $d['animal']['breed'] }}@endif)</td>
            <th>{{ __('reports.encounter.microchip') }}</th><td>{{ $d['animal']['microchip'] }}</td></tr>
        <tr><th>{{ __('reports.encounter.owner') }}</th><td>{{ $d['owner']['name'] }}@if($d['owner']['city']), {{ $d['owner']['city'] }}@endif</td>
            <th>{{ __('reports.encounter.birth_date') }}</th><td>{{ $d['animal']['birth_date'] }}</td></tr>
        <tr><th>{{ __('reports.encounter.practitioner') }}</th><td>{{ $d['practitioner'] }}</td>
            <th>{{ __('reports.encounter.period') }}</th><td>{{ $d['encounter']['started_at'] }} &ndash; {{ $d['encounter']['ended_at'] }}</td></tr>
    </table>

    <h2>{{ __('reports.encounter.anamnesis') }}</h2>
    <p class="pre"><strong>{{ __('reports.encounter.complaint') }}:</strong> {{ $d['encounter']['chief_complaint'] }}</p>
    <p class="pre">{{ $d['encounter']['history'] }}</p>

    @foreach($d['records'] as $record)
        <h2>{{ __('reports.encounter.record') }} ({{ $record['type'] }}, v{{ $record['version'] }}, {{ __('reports.encounter.signed') }} {{ $record['signed_at'] }})</h2>
        <table>
            <tr><th style="width:22%">{{ __('reports.encounter.subjective') }}</th><td class="pre">{{ $record['subjective'] }}</td></tr>
            <tr><th>{{ __('reports.encounter.objective') }}</th><td class="pre">{{ $record['objective'] }}</td></tr>
            <tr><th>{{ __('reports.encounter.assessment') }}</th><td class="pre">{{ $record['assessment'] }}</td></tr>
            <tr><th>{{ __('reports.encounter.plan') }}</th><td class="pre">{{ $record['plan'] }}</td></tr>
        </table>
    @endforeach
    @if(count($d['records']) === 0)
        <p class="muted">{{ __('reports.encounter.no_signed_records') }}</p>
    @endif

    @if(count($d['services']))
        <h2>{{ __('reports.encounter.services') }}</h2>
        <table>
            <tr><th>{{ __('reports.encounter.service') }}</th><th>{{ __('reports.encounter.quantity') }}</th></tr>
            @foreach($d['services'] as $service)
                <tr><td>{{ $service['name'] }}</td><td>{{ $service['quantity'] }}</td></tr>
            @endforeach
        </table>
    @endif

    @if(count($d['medications']) || count($d['applied']))
        <h2>{{ __('reports.encounter.applied') }}</h2>
        <table>
            <tr><th>{{ __('reports.encounter.substance') }}</th><th>{{ __('reports.encounter.dose') }}</th><th>{{ __('reports.encounter.batch') }}</th><th>{{ __('reports.encounter.expiry') }}</th></tr>
            @foreach($d['medications'] as $m)
                <tr><td>{{ $m['name'] }} ({{ $m['route'] }}, {{ $m['frequency'] }}@if($m['duration']), {{ $m['duration'] }}@endif)</td><td>{{ $m['dose'] }}</td><td>{{ $m['batch_number'] }}</td><td>{{ $m['expiry_date'] }}</td></tr>
            @endforeach
            @foreach($d['applied'] as $a)
                <tr><td>{{ $a['item'] }}</td><td>{{ $a['quantity'] }} {{ $a['unit'] }}</td><td>{{ $a['batch_number'] }}</td><td>{{ $a['expiry_date'] }}</td></tr>
            @endforeach
        </table>
    @endif

    @if(count($d['lab_results']))
        <h2>{{ __('reports.encounter.findings') }}</h2>
        <table>
            <tr><th>{{ __('reports.encounter.test') }}</th><th>{{ __('reports.encounter.result') }}</th></tr>
            @foreach($d['lab_results'] as $l)
                <tr><td>{{ $l['test'] }}<br><span class="muted">{{ $l['reported_at'] }}</span></td>
                    <td>{{ implode('; ', $l['results']) }}@if($l['interpretation']) <br><span class="pre">{{ $l['interpretation'] }}</span>@endif</td></tr>
            @endforeach
        </table>
    @endif

    <p class="muted" style="margin-top:18px">{{ __('reports.encounter.disclaimer') }}</p>
</body>
</html>
