<x-directory.layout :title="$heading" :description="$intro" :canonical="$canonical" :noindex="$noindex" :jsonld="$jsonld">
    <section class="dir-hero">
        <div class="dir-hero-art"><x-directory.silhouette :kind="$silhouette" /></div>
        <div>
            <h1>{{ $heading }}</h1>
            <p>{{ $intro }}</p>
            @if($mode === 'farmers')<p class="dir-note">{{ __('directory.farmers.note') }}</p>@endif
            <p><button type="button" class="dir-btn dir-btn-ghost" id="dir-nearest" data-label-fail="{{ __('directory.nearest.fail') }}">{{ __('directory.nearest.button') }}</button>
               <span class="dir-note">{{ __('directory.nearest.privacy') }}</span></p>
        </div>
    </section>
    @include('public.directory._filters', ['action' => $action, 'f' => $filters, 'cities' => $cityOptions])
    <p class="dir-count">{{ trans_choice('directory.count', $profiles->total(), ['count' => $profiles->total()]) }}</p>
    @if($profiles->isEmpty())
        <div class="dir-empty"><x-directory.silhouette kind="cat" /><strong>{{ __('directory.empty.title') }}</strong><p>{{ __('directory.empty.text') }}</p></div>
    @else
        <div class="dir-grid">@foreach($profiles as $p)@include('public.directory._card', ['p' => $p])@endforeach</div>
        {{ $profiles->onEachSide(1)->links('pagination::default') }}
    @endif
    <section class="dir-cities"><h2>{{ __('directory.cities.title') }}</h2>
        <p>@foreach($cityLinks as $slug => $name)<a class="dir-chip" href="{{ route('directory.city', $slug) }}">{{ $name }}</a>@endforeach</p>
    </section>
    <p><a href="{{ route('directory.add') }}">{{ __('directory.add.link') }}</a></p>
    <script>
        (function () {
            var b = document.getElementById('dir-nearest'); if (!b) return;
            var centers = @json($centers);
            b.addEventListener('click', function () {
                if (!navigator.geolocation) { b.textContent = b.dataset.labelFail; return; }
                navigator.geolocation.getCurrentPosition(function (pos) {
                    var best = null, bd = 1e12, r = Math.PI / 180;
                    Object.keys(centers).forEach(function (slug) {
                        var c = centers[slug], dLat = (c[0] - pos.coords.latitude) * r, dLng = (c[1] - pos.coords.longitude) * r;
                        var a = Math.sin(dLat / 2) ** 2 + Math.cos(pos.coords.latitude * r) * Math.cos(c[0] * r) * Math.sin(dLng / 2) ** 2;
                        var d = 12742 * Math.asin(Math.sqrt(a));
                        if (d < bd) { bd = d; best = slug; }
                    });
                    if (best) { window.location.href = @json(url('/imenik/grad')) + '/' + best; }
                }, function () { b.textContent = b.dataset.labelFail; });
            });
        })();
    </script>
</x-directory.layout>
