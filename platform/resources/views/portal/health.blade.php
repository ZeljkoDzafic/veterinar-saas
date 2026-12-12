<x-portal.layout :title="__('portal_web.nav.health')" active="more">
    <h1>{{ __('portal_web.nav.health') }}</h1>
    <h2>{{ __('portal_web.health.vaccinations') }}</h2>
    @include('portal._vaccinations', ['rows' => $vaccinations, 'showAnimal' => true])
    <h2>{{ __('portal_web.health.dewormings') }}</h2>
    @include('portal._dewormings', ['rows' => $dewormings, 'showAnimal' => true])
    @if(count($medications) > 0)<h2>{{ __('portal_web.health.medications') }}</h2>@include('portal._medications', ['rows' => $medications, 'showAnimal' => true])@endif
    <h2>{{ __('portal_web.health.lab_results') }}</h2>
    @if(count($labResults) === 0)
        <p class="pw-muted">{{ __('portal_web.health.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($labResults as $l)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ $l['test_name'] }}</strong><span class="pw-muted">{{ \App\Support\Portal\Fmt::date($l['reported_at']) }}</span></div>
                    <span class="pw-muted">{{ $l['animal'] }}@if($l['lab_name']) · {{ $l['lab_name'] }}@endif</span>
                    @if(! empty($l['interpretation']))<span class="pw-small">{{ $l['interpretation'] }}</span>@endif
                </li>
            @endforeach
        </ul>
        <p class="pw-disclaimer">{{ __('owner_portal.results_disclaimer') }}</p>
    @endif
</x-portal.layout>
