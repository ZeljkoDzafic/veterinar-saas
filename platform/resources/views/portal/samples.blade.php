<x-portal.layout :title="__('portal_web.nav.samples')" active="more">
    <h1>{{ __('portal_web.nav.samples') }}</h1>
    <p class="pw-muted">{{ __('portal_web.samples.intro') }}</p>
    @if(count($samples) === 0)
        <p class="pw-muted">{{ __('portal_web.samples.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($samples as $s)
                <li><a class="pw-item" href="{{ route('portal.sample', $s['id']) }}">
                    <div class="pw-item-head"><strong>{{ $s['sample_code'] }} · {{ $s['sample_type'] }}</strong><span class="pw-chip {{ $s['status'] === 'completed' ? 'ok' : '' }}">{{ \App\Support\Portal\Fmt::label('sample_status', $s['status']) }}</span></div>
                    <span class="pw-muted">{{ \App\Support\Portal\Fmt::date($s['collected_at']) }}@if($s['subject']) · {{ $s['subject'] }}@endif</span>
                    @if($s['has_abnormal_results'])<span class="pw-chip warn">{{ __('portal_web.samples.abnormal') }}</span>@endif
                </a></li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
