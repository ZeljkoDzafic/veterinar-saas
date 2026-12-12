<x-filament-panels::page>
    <p class="text-sm">{{ __('groups.overview.help') }}</p>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="block text-sm">{{ __('reports.stock.from_date') }}
            <input type="date" wire:model.live="from" class="block w-full rounded border p-2">
        </label>
        <label class="block text-sm">{{ __('reports.stock.to_date') }}
            <input type="date" wire:model.live="to" class="block w-full rounded border p-2">
        </label>
    </div>

    @php($usage = $this->userUsage())
    <p class="text-sm" data-testid="group-users">{{ __('groups.overview.users', ['used' => $usage['used'], 'limit' => $usage['limit']]) }}</p>

    @php($units = $this->units())
    @if (count($units) === 0)
        <p>{{ __('groups.overview.empty') }}</p>
    @else
        <table class="w-full text-sm" data-testid="group-units">
            <thead><tr>
                <th>{{ __('groups.overview.unit') }}</th><th>{{ __('groups.overview.type') }}</th><th>{{ __('groups.overview.appointments') }}</th>
                <th>{{ __('scheduling.statuses.completed') }}</th><th>{{ __('scheduling.statuses.no_show') }}</th>
                <th>{{ __('scheduling.statuses.slot_exceeded') }}</th><th>{{ __('groups.overview.cancelled') }}</th>
                <th>{{ __('groups.overview.practitioners') }}</th><th>{{ __('groups.overview.warehouses') }}</th>
                <th>{{ __('groups.overview.expiring') }}</th><th>{{ __('groups.overview.expired') }}</th>
            </tr></thead>
            <tbody>
            @foreach ($units as $u)
                <tr>
                    <td>{{ $u['name'] }}@if($u['city']) <span class="text-gray-500">({{ $u['city'] }})</span>@endif</td>
                    <td>{{ __('groups.types.'.$u['type']) }}</td>
                    <td>{{ $u['appointments_total'] }}</td>
                    <td>{{ $u['appointments_by_status']['completed'] }}</td>
                    <td>{{ $u['appointments_by_status']['no_show'] }}</td>
                    <td>{{ $u['appointments_by_status']['slot_exceeded'] }}</td>
                    <td>{{ $u['appointments_by_status']['cancelled'] + $u['appointments_by_status']['cancelled_justified'] + $u['appointments_by_status']['cancelled_by_vet'] }}</td>
                    <td>{{ $u['active_practitioners'] }}</td>
                    <td>{{ $u['warehouses'] }}</td>
                    <td>{{ $u['batches_expiring'] }}</td>
                    <td>{{ $u['batches_expired_in_stock'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-filament-panels::page>
