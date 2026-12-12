<x-portal.layout :title="__('portal_web.nav.farms')" active="farms">
    <h1>{{ __('portal_web.nav.farms') }}</h1>
    @if(count($farms) === 0)
        <div class="mv-empty">@include('brand.animal', ['type' => 'cow', 'class' => 'mv-animal'])<strong>{{ __('portal_web.farms.empty_title') }}</strong><span>{{ __('portal_web.farms.empty_text') }}</span></div>
    @else
        <ul class="pw-list">
            @foreach($farms as $f)
                <li>
                    <a class="pw-item" href="{{ route('portal.farm', $f['id']) }}">
                        <div class="pw-item-head"><strong>{{ $f['name'] }}</strong><span class="pw-muted">{{ $f['city'] }}</span></div>
                        @if($f['address'])<span class="pw-muted">{{ $f['address'] }}</span>@endif
                        <span>@foreach($f['herds'] as $h)<span class="pw-tag">{{ $h['name'] }}@if($h['species']) ({{ $h['species'] }})@endif · {{ $h['head_count'] }}</span>@endforeach</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
