<x-portal.layout :title="__('portal_web.nav.pets')" active="pets">
    <h1>{{ __('portal_web.nav.pets') }}</h1>
    @if(count($pets) === 0)
        <div class="mv-empty">@include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal'])<strong>{{ __('portal_web.pets.empty_title') }}</strong><span>{{ __('portal_web.pets.empty_text') }}</span></div>
    @else
        <div class="pw-cards">@foreach($pets as $pet) @include('portal._pet-card', ['pet' => $pet]) @endforeach</div>
    @endif
</x-portal.layout>
