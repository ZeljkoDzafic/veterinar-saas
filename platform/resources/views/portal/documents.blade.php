<x-portal.layout :title="__('portal_web.nav.documents')" active="more">
    <h1>{{ __('portal_web.nav.documents') }}</h1>
    @if(count($documents) === 0)
        <p class="pw-muted">{{ __('portal_web.documents.none') }}</p>
    @else
        <ul class="pw-list">
            @foreach($documents as $d)
                <li class="pw-item">
                    <div class="pw-item-head"><strong>{{ $d['name'] }}</strong><span class="pw-muted">{{ \App\Support\Portal\Fmt::date($d['created_at']) }}</span></div>
                    <span class="pw-muted">{{ \App\Support\Portal\Fmt::label('document_type', $d['type']) }}@if($d['size']) · {{ number_format(((int) $d['size']) / 1024, 0, ',', '.') }} KB @endif</span>
                    <div class="pw-actions"><a class="mv-btn mv-btn-ghost mv-btn-sm" href="{{ route('portal.documents.download', $d['id']) }}">{{ __('portal_web.documents.download') }}</a></div>
                </li>
            @endforeach
        </ul>
    @endif
</x-portal.layout>
