@props(['cells', 'label' => null])
{{-- Calendar strip: $cells = 12 x ['label' => 'Jan', 'state' => 'done|due|plan|null', 'title' => 'optional'] --}}
<ol class="mv-strip" @if($label) role="img" aria-label="{{ $label }}" @endif>
    @foreach($cells as $cell)
        <li @class([$cell['state'] ?? null]) @if(!empty($cell['title'])) title="{{ $cell['title'] }}" @endif><span aria-hidden="true">{{ $cell['label'] }}</span></li>
    @endforeach
</ol>
