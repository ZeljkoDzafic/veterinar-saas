<x-filament-widgets::widget>
    @php($pets = $this->getPets())
    @if($pets->isEmpty())
        <div class="mv-empty">
            @include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal'])
            <strong>{{ __('app.owner_pets_empty_title') }}</strong>
            <span>{{ __('app.owner_pets_empty_text') }}</span>
        </div>
    @else
        <div class="mv-owner-grid" role="list" aria-label="{{ __('app.owner_pets_title') }}">
            @foreach($pets as $pet)
                <a class="mv-id" role="listitem" href="{{ $pet['url'] }}">
                    <div class="mv-id-top"><span>{{ __('app.card_title') }}</span><span class="mv-id-hole" aria-hidden="true"></span></div>
                    <div class="mv-id-body">
                        <div class="mv-id-photo">@include('brand.animal', ['type' => $pet['type'], 'class' => 'mv-animal'])</div>
                        <div><p class="mv-id-name">{{ $pet['name'] }}</p><p class="mv-id-sub">{{ $pet['species'] }}</p></div>
                    </div>
                    <dl class="mv-id-fields">
                        <div><dt>{{ __('app.card_born') }}</dt><dd>{{ $pet['born'] ?? '-' }}</dd></div>
                        <div><dt>{{ __('app.card_chip') }}</dt><dd class="mono">{{ $pet['chip'] ?: '-' }}</dd></div>
                        <div style="grid-column:1/-1"><dt>{{ __('app.owner_pets_next') }}</dt><dd>@if($pet['next']){{ $pet['next'] }}@if($pet['overdue']) <span class="mv-late">{{ __('app.schedule_overdue') }}</span>@endif @else {{ __('app.owner_pets_none') }} @endif</dd></div>
                    </dl>
                </a>
            @endforeach
        </div>
    @endif
</x-filament-widgets::widget>
