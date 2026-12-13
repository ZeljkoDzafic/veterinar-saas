<x-portal.layout :title="__('portal_web.appointments.book')" active="appointments">
    <p><a href="{{ route('portal.appointments') }}">&larr; {{ __('portal_web.nav.appointments') }}</a></p>
    <h1>{{ __('portal_web.appointments.book') }}</h1>
    @if(count($animals) === 0 || count($services) === 0)
        <div class="pw-alert">{{ __('portal_web.appointments.not_available') }}</div>
    @else
        <form method="get" action="{{ route('portal.booking') }}" class="pw-card">
            <div class="pw-field">
                <label for="animal">{{ __('portal_web.appointments.animal') }}</label>
                <select id="animal" name="animal" required>
                    <option value="">{{ __('portal_web.choose_option') }}</option>
                    @foreach($animals as $a)<option value="{{ $a['id'] }}" @selected($chosen['animal'] === $a['id'])>{{ $a['name'] }}</option>@endforeach
                </select>
            </div>
            <div class="pw-field">
                <label for="service">{{ __('portal_web.appointments.service') }}</label>
                <select id="service" name="service" required>
                    <option value="">{{ __('portal_web.choose_option') }}</option>
                    @foreach($services as $s)<option value="{{ $s['id'] }}" @selected($chosen['service'] === $s['id'])>{{ $s['name'] }} ({{ $s['duration_minutes'] }} min)</option>@endforeach
                </select>
            </div>
            @if(count($practitioners) > 0)
                <div class="pw-field">
                    <label for="practitioner">{{ __('portal_web.appointments.practitioner') }}</label>
                    <select id="practitioner" name="practitioner">
                        <option value="">{{ __('portal_web.appointments.any_practitioner') }}</option>
                        @foreach($practitioners as $p)<option value="{{ $p['id'] }}" @selected($chosen['practitioner'] === $p['id'])>{{ $p['name'] }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="pw-field">
                <label for="date">{{ __('portal_web.appointments.date') }}</label>
                <input id="date" name="date" type="date" value="{{ $chosen['date'] }}" min="{{ now()->toDateString() }}" required>
            </div>
            <button class="mv-btn mv-btn-primary" type="submit">{{ __('portal_web.appointments.find_slots') }}</button>
        </form>

        @if($error)<div class="pw-alert bad" role="alert">{{ $error }}</div>@endif
        @php($picked = collect($services)->firstWhere('id', $chosen['service']))
        @if($picked && ($picked['package'] ?? null))
            <div class="pw-alert ok" data-testid="package-note">{{ __('deposits.booking.package_note', ['name' => $picked['package']['name'], 'left' => $picked['package']['sessions_left']]) }}</div>
        @elseif($picked && ($picked['deposit'] ?? null))
            <div class="pw-alert" data-testid="deposit-note">{{ __('deposits.booking.deposit_note', ['amount' => $picked['deposit']['amount'], 'currency' => $picked['deposit']['currency'], 'hours' => $picked['deposit']['pay_within_hours'], 'refund' => $picked['deposit']['free_refund_hours_before']]) }}@if($picked['deposit']['kept_on_no_show']) {{ __('deposits.booking.deposit_kept') }}@endif</div>
        @endif
        @if($chosen['service'] && $chosen['animal'] && ! $error)
            <h2>{{ __('portal_web.appointments.free_slots') }}</h2>
            @if(count($slots) === 0)
                <p class="pw-muted">{{ __('portal_web.appointments.no_slots') }}</p>
            @else
                <ul class="pw-slots">
                    @foreach($slots as $slot)
                        <li>
                            <form method="post" action="{{ route('portal.appointments.store') }}">
                                @csrf
                                <input type="hidden" name="animal_id" value="{{ $chosen['animal'] }}">
                                <input type="hidden" name="service_id" value="{{ $chosen['service'] }}">
                                <input type="hidden" name="starts_at" value="{{ $slot['starts_at'] }}">
                                @if($slot['practitioner_id'])<input type="hidden" name="practitioner_id" value="{{ $slot['practitioner_id'] }}">@endif
                                <button class="mv-btn mv-btn-ghost mv-btn-sm" type="submit">{{ \App\Support\Portal\Fmt::parse($slot['starts_at'])?->format('H:i') }}@if($slot['practitioner_name']) · {{ $slot['practitioner_name'] }}@endif</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <p class="pw-muted pw-small">{{ __('portal_web.appointments.slot_help') }}</p>
            @endif
        @endif
    @endif
</x-portal.layout>
