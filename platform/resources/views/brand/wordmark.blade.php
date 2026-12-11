<span class="mv-wordmark" @if(!empty($label)) aria-label="{{ $label }}" @endif>
    @include('brand.mark', ['size' => $size ?? 36])
    <span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span>
</span>
