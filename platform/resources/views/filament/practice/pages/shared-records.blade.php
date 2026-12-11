<x-filament-panels::page>
    <div class="flex flex-col gap-4">
        <p class="text-sm text-gray-600">{{ __('shared.intro') }}</p>
        <table class="w-full text-left text-sm">
            <thead>
                <tr>
                    <th class="border-b px-3 py-2 font-semibold">{{ __('shared.col_source') }}</th>
                    <th class="border-b px-3 py-2 font-semibold">{{ __('shared.col_categories') }}</th>
                    <th class="border-b px-3 py-2 font-semibold">{{ __('shared.col_expires') }}</th>
                    <th class="border-b px-3 py-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->shares() as $share)
                    <tr>
                        <td class="border-b px-3 py-2">#{{ $share['source_organization_id'] }} / {{ __('shared.animal') }} #{{ $share['animal_id'] }}</td>
                        <td class="border-b px-3 py-2">{{ implode(', ', $share['categories']) }}</td>
                        <td class="border-b px-3 py-2">{{ \Illuminate\Support\Carbon::parse($share['expires_at'])->format('d.m.Y.') }}</td>
                        <td class="border-b px-3 py-2">
                            <x-filament::button size="sm" wire:click="open({{ $share['source_organization_id'] }}, {{ $share['animal_id'] }}, @js($share['categories']))">{{ __('shared.open') }}</x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-6 text-gray-500">{{ __('shared.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>

        @if ($opened !== null)
            <pre class="overflow-auto rounded-lg bg-gray-50 p-3 text-xs">{{ json_encode($opened, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        @endif
    </div>
</x-filament-panels::page>
