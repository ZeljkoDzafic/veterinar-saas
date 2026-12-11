<x-filament-panels::page>
    <div class="grid gap-3 sm:grid-cols-5">
        <label class="block text-sm">{{ __('reports.stock.from_date') }}
            <input type="date" wire:model.live="from" class="block w-full rounded border p-2">
        </label>
        <label class="block text-sm">{{ __('reports.stock.to_date') }}
            <input type="date" wire:model.live="to" class="block w-full rounded border p-2">
        </label>
        <label class="block text-sm">{{ __('reports.stock.warehouse') }}
            <select wire:model.live="warehouseId" class="block w-full rounded border p-2">
                <option value="">{{ __('reports.stock.all') }}</option>
                @foreach ($this->warehouses() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">{{ __('reports.stock.item') }}
            <select wire:model.live="itemId" class="block w-full rounded border p-2">
                <option value="">{{ __('reports.stock.all') }}</option>
                @foreach ($this->items() as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">{{ __('reports.stock.type') }}
            <select wire:model.live="type" class="block w-full rounded border p-2">
                <option value="">{{ __('reports.stock.all') }}</option>
                @foreach (['receipt', 'dispense', 'administration', 'waste', 'adjustment', 'transfer', 'return'] as $t)
                    <option value="{{ $t }}">{{ __('inventory.movement_types.'.$t) }}</option>
                @endforeach
            </select>
        </label>
    </div>

    @php($rows = $this->rows())
    <table class="w-full text-sm" data-testid="movements-table">
        <thead><tr>
            <th>{{ __('reports.stock.when') }}</th><th>{{ __('reports.stock.type') }}</th><th>{{ __('reports.stock.item') }}</th>
            <th>{{ __('reports.stock.batch') }}</th><th>{{ __('reports.stock.expiry') }}</th><th>{{ __('reports.stock.quantity') }}</th>
            <th>{{ __('reports.stock.from') }}</th><th>{{ __('reports.stock.to') }}</th><th>{{ __('reports.stock.by') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td>{{ $r['occurred_at'] }}</td><td>{{ __('inventory.movement_types.'.$r['type']) }}</td><td>{{ $r['item'] }}</td>
                <td>{{ $r['batch_number'] }}</td><td>{{ $r['expiry_date'] }}</td><td>{{ $r['quantity'] }} {{ $r['unit'] }}</td>
                <td>{{ $r['source'] }}</td><td>{{ $r['destination'] }}</td><td>{{ $r['performed_by'] }}</td>
            </tr>
        @empty
            <tr><td colspan="9">{{ __('reports.stock.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</x-filament-panels::page>
