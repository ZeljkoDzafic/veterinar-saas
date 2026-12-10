<!doctype html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <title>{{ __('Vakcinalni certifikat') }} {{ $certificate->certificate_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td, th { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; }
        .muted { color: #6b7280; font-size: 10px; }
    </style>
</head>
<body>
    <h1>Moj Veterinar &mdash; vakcinalni certifikat</h1>
    <p class="muted">Br. {{ $certificate->certificate_number }} &middot; izdat {{ $certificate->issued_at?->format('d.m.Y') }}
        @if($certificate->expires_at) &middot; važi do {{ $certificate->expires_at->format('d.m.Y') }} @endif</p>

    <table>
        <tr><th>Životinja</th><td>{{ $data['animal']['name'] ?? '' }} ({{ $data['animal']['species'] ?? '' }})</td></tr>
        <tr><th>Mikročip</th><td>{{ $data['animal']['microchip'] ?? '' }}</td></tr>
        <tr><th>Vlasnik</th><td>{{ $data['owner']['name'] ?? '' }}, {{ $data['owner']['city'] ?? '' }}</td></tr>
        <tr><th>Ambulanta</th><td>{{ $data['organization']['name'] ?? '' }}</td></tr>
    </table>

    @php($rows = isset($data['vaccinations']) ? $data['vaccinations'] : (isset($data['vaccination']) ? [$data['vaccination']] : []))
    <table>
        <tr><th>Vakcina</th><th>Serija</th><th>Datum</th><th>Sljedeća doza</th></tr>
        @foreach($rows as $row)
            <tr>
                <td>{{ $row['vaccine'] ?? '' }}</td>
                <td>{{ $row['batch_number'] ?? '' }}</td>
                <td>{{ isset($row['administered_at']) ? \Illuminate\Support\Carbon::parse($row['administered_at'])->format('d.m.Y') : '' }}</td>
                <td>{{ $row['next_due'] ?? '' }}</td>
            </tr>
        @endforeach
    </table>

    <p class="muted">Kontrolni kod: {{ $certificate->qr_code_hash }}. Ovaj dokument je izvod iz evidencije ambulante; pravna važnost (npr. za putovanje) je NEPOTVRĐENA i zavisi od zahtjeva države odredišta.</p>
</body>
</html>
