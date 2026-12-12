<x-portal.layout :title="$sample['sample_code']" active="more">
    <p><a href="{{ route('portal.samples') }}">&larr; {{ __('portal_web.nav.samples') }}</a></p>
    <h1>{{ $sample['sample_code'] }}</h1>
    <p><span class="pw-chip {{ $sample['status'] === 'completed' ? 'ok' : '' }}">{{ \App\Support\Portal\Fmt::label('sample_status', $sample['status']) }}</span></p>
    <div class="pw-card">
        <dl class="pw-kv">
            <div><dt>{{ __('portal_web.samples.type') }}</dt><dd>{{ $sample['sample_type'] }}</dd></div>
            <div><dt>{{ __('portal_web.samples.subject') }}</dt><dd>{{ $sample['subject'] ?: '-' }}</dd></div>
            <div><dt>{{ __('portal_web.samples.collected_at') }}</dt><dd>{{ \App\Support\Portal\Fmt::date($sample['collected_at']) }}</dd></div>
            <div><dt>{{ __('portal_web.samples.collected_by') }}</dt><dd>{{ $sample['collected_by'] ?: '-' }}</dd></div>
            <div><dt>{{ __('portal_web.samples.lab') }}</dt><dd>{{ $sample['external_lab_name'] ?: '-' }}</dd></div>
            <div><dt>{{ __('portal_web.samples.reported_at') }}</dt><dd>{{ \App\Support\Portal\Fmt::date($sample['reported_at']) }}</dd></div>
        </dl>
        @if(! empty($sample['tests_requested']))<p><strong>{{ __('portal_web.samples.tests') }}:</strong> @foreach($sample['tests_requested'] as $t)<span class="pw-tag">{{ $t }}</span>@endforeach</p>@endif
    </div>

    <h2>{{ __('portal_web.samples.results') }}</h2>
    @if(empty($sample['results']))
        <p class="pw-muted">{{ $sample['status'] === 'completed' ? __('portal_web.samples.no_results') : __('portal_web.samples.pending') }}</p>
    @else
        <div class="pw-card">
            @foreach($sample['results'] as $r)
                @php($flag = strtoupper((string) ($r['flag'] ?? 'N')))
                <div class="pw-result">
                    <strong>{{ $r['name'] }}</strong>
                    <span><strong>{{ $r['value'] }}</strong> {{ $r['unit'] ?? '' }} <span class="pw-chip {{ in_array($flag, ['N', ''], true) ? 'ok' : 'warn' }}">{{ \App\Support\Portal\Fmt::label('flag', $flag === '' ? 'N' : $flag) }}</span></span>
                    @if(($r['ref_low'] ?? '') !== '' || ($r['ref_high'] ?? '') !== '')<span class="ref">{{ __('portal_web.samples.reference') }}: {{ $r['ref_low'] ?? '' }} - {{ $r['ref_high'] ?? '' }} {{ $r['unit'] ?? '' }}</span>@endif
                </div>
            @endforeach
        </div>
    @endif
    @if(! empty($sample['veterinarian_note']))<div class="pw-card"><h3>{{ __('portal_web.samples.vet_note') }}</h3><p>{{ $sample['veterinarian_note'] }}</p></div>@endif
    @if(! empty($sample['document_id']))<p><a class="mv-btn mv-btn-primary" href="{{ route('portal.documents.download', $sample['document_id']) }}">{{ __('portal_web.samples.pdf') }}</a></p>@endif
    <p class="pw-disclaimer">{{ $sample['disclaimer'] ?? __('owner_portal.results_disclaimer') }}</p>
</x-portal.layout>
