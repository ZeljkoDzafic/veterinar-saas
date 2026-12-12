@if(count($rows) === 0)
    <p class="pw-muted">{{ __('portal_web.health.none') }}</p>
@else
    <ul class="pw-list">
        @foreach($rows as $d)
            <li class="pw-item"><div class="pw-item-head"><strong>{{ $d['product_name'] }}</strong></div><span class="pw-muted">@if(! empty($showAnimal)){{ $d['animal'] }} · @endif{{ __('portal_web.health.given') }} {{ \App\Support\Portal\Fmt::date($d['administered_at']) }}@if($d['next_due_at']) · {{ __('portal_web.health.next') }} {{ \App\Support\Portal\Fmt::date($d['next_due_at']) }}@endif</span></li>
        @endforeach
    </ul>
@endif
