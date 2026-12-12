@php($sil = \App\Support\Brand\Brand::silhouette($pet['species_code'] ?? null))
<a class="mv-id" href="{{ route('portal.pet', $pet['id']) }}">
    <div class="mv-id-top"><span>{{ __('portal_web.pet.card_title') }}</span><span class="mv-id-hole" aria-hidden="true"></span></div>
    <div class="mv-id-body">
        <div class="mv-id-photo">@include('brand.animal', ['type' => $sil, 'class' => 'mv-animal'])</div>
        <div><p class="mv-id-name">{{ $pet['name'] }}</p><p class="mv-id-sub">{{ trim(($pet['species'] ?? '').' '.(($pet['breed'] ?? null) ? '· '.$pet['breed'] : '')) }}</p></div>
    </div>
    <dl class="mv-id-fields">
        <div><dt>{{ __('portal_web.pet.age') }}</dt><dd>{{ $pet['age'] ?? '-' }}</dd></div>
        <div><dt>{{ __('portal_web.pet.microchip') }}</dt><dd class="mono">{{ $pet['microchip'] ?: '-' }}</dd></div>
    </dl>
</a>
