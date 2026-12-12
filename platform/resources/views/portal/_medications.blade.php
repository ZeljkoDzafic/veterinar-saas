<ul class="pw-list">
    @foreach($rows as $m)
        <li class="pw-item">
            <div class="pw-item-head"><strong>{{ $m['name'] }}</strong>@if(! empty($showAnimal))<span class="pw-muted">{{ $m['animal'] }}</span>@endif</div>
            <span class="pw-muted">{{ trim($m['dose'].' '.($m['frequency'] ?? '').' '.($m['duration'] ?? '')) }}</span>
            @if($m['instructions'])<span class="pw-small">{{ $m['instructions'] }}</span>@endif
        </li>
    @endforeach
</ul>
