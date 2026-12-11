<x-filament-panels::page>
    <form wire:submit="transfer" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">{{ __('inventory.transfer.submit') }}</x-filament::button>
    </form>
</x-filament-panels::page>
