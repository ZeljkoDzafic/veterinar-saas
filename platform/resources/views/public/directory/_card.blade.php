<article class="dir-card">
    <h3><a href="{{ route('directory.show', $p->slug) }}">{{ $p->name }}</a></h3>
    <p class="dir-meta">{{ __('directory.kind.'.$p->kind) }} · {{ $p->city }}@if($p->canton), {{ $p->canton }}@endif</p>
    @if($p->address)<p>{{ $p->address }}</p>@endif
    @if($p->phone)<p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $p->phone) }}">{{ $p->phone }}</a></p>@endif
    <p class="dir-tags">
        @if($p->has_emergency)<span class="dir-tag dir-tag-hot">{{ __('directory.tag.emergency') }}</span>@endif
        @if($p->serves_pets)<span class="dir-tag">{{ __('directory.tag.pets') }}</span>@endif
        @if($p->serves_livestock)<span class="dir-tag">{{ __('directory.tag.livestock') }}</span>@endif
        @if($p->open_weekends)<span class="dir-tag">{{ __('directory.tag.weekend') }}</span>@endif
        @if(! $p->isClaimed())<span class="dir-tag dir-tag-muted">{{ __('directory.unclaimed.badge') }}</span>@else<span class="dir-tag dir-tag-ok">{{ __('directory.claimed.badge') }}</span>@endif
    </p>
</article>
