@if(count($rows) === 0)
    <p class="pw-muted">{{ __('portal_web.health.none') }}</p>
@else
    <ul class="pw-list">
        @foreach($rows as $v)
            <li class="pw-item">
                <div class="pw-item-head"><strong>{{ $v['vaccine'] }}</strong>@if($v['is_overdue'])<span class="pw-chip bad">{{ __('portal_web.reminders.overdue') }}</span>@elseif($v['is_due'])<span class="pw-chip warn">{{ __('portal_web.health.due_soon') }}</span>@endif</div>
                <span class="pw-muted">@if(! empty($showAnimal)){{ $v['animal'] }} · @endif{{ __('portal_web.health.given') }} {{ \App\Support\Portal\Fmt::date($v['administered_at']) }}@if($v['next_due_at']) · {{ __('portal_web.health.next') }} {{ \App\Support\Portal\Fmt::date($v['next_due_at']) }}@endif</span>
                @if($v['certificate_number'])<span class="pw-small pw-muted">{{ __('portal_web.health.certificate') }}: {{ $v['certificate_number'] }}</span>@endif
            </li>
        @endforeach
    </ul>
@endif
