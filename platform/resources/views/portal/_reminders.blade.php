@if(count($items) === 0)
    <p class="pw-muted">{{ __('portal_web.reminders.none') }}</p>
@else
    <ul class="pw-list">
        @foreach($items as $r)
            <li class="pw-item">
                <div class="pw-item-head">
                    <strong>{{ \App\Support\Portal\Fmt::label('reminder_kind', $r['kind']) }}@if($r['title']): {{ $r['title'] }}@endif</strong>
                    <span class="pw-chip {{ $r['overdue'] ? 'bad' : '' }}">{{ $r['overdue'] ? __('portal_web.reminders.overdue') : __('portal_web.reminders.due') }} {{ \App\Support\Portal\Fmt::date($r['due_at']) }}</span>
                </div>
                @if($r['subject'])<span class="pw-muted">{{ $r['subject'] }}</span>@endif
            </li>
        @endforeach
    </ul>
@endif
