<x-filament-panels::page>
    <p>{{ __('api.keys_help') }}</p>

    @if ($newSecret)
        <div class="fi-section p-4 rounded-xl ring-1 ring-gray-950/10">
            <p class="font-semibold">{{ __('api.keys_secret') }}</p>
            <code class="break-all" data-testid="new-secret">{{ $newSecret }}</code>
        </div>
    @endif

    <form wire:submit="issue" class="space-y-3">
        <label class="block">{{ __('api.keys_name') }}
            <input type="text" wire:model="name" required maxlength="80" class="block w-full rounded border p-2">
        </label>
        <fieldset>
            <legend>{{ __('api.keys_scopes') }}</legend>
            @foreach (\App\Domain\Integration\ApiKeyService::SCOPES as $scope)
                <label class="block"><input type="checkbox" wire:model="scopes" value="{{ $scope }}"> {{ $scope }}</label>
            @endforeach
        </fieldset>
        <label class="block">{{ __('api.keys_lifetime') }}
            <input type="number" wire:model="lifetimeDays" min="1" max="{{ \App\Domain\Integration\ApiKeyService::MAX_LIFETIME_DAYS }}" class="block rounded border p-2">
        </label>
        <x-filament::button type="submit">{{ __('api.keys_create') }}</x-filament::button>
    </form>

    @php($keys = $this->keys())
    @if ($keys->isEmpty())
        <p>{{ __('api.keys_empty') }}</p>
    @else
        <table class="w-full text-sm">
            <thead><tr>
                <th>{{ __('api.keys_name') }}</th><th>{{ __('api.keys_prefix') }}</th><th>{{ __('api.keys_scopes') }}</th>
                <th>{{ __('api.keys_expires') }}</th><th>{{ __('api.keys_last_used') }}</th><th>{{ __('api.keys_status') }}</th><th></th>
            </tr></thead>
            <tbody>
            @foreach ($keys as $key)
                <tr>
                    <td>{{ $key->name }}</td>
                    <td><code>{{ $key->prefix }}…</code></td>
                    <td>{{ implode(', ', $key->scopes) }}</td>
                    <td>{{ $key->expires_at->format('d.m.Y.') }}</td>
                    <td>{{ $key->last_used_at?->format('d.m.Y. H:i') }}</td>
                    <td>{{ $key->revoked_at ? __('api.keys_revoked') : ($key->isActive() ? __('api.keys_active') : __('api.keys_expired')) }}</td>
                    <td>
                        @if ($key->isActive())
                            <x-filament::button size="sm" wire:click="rotate({{ $key->id }})">{{ __('api.keys_rotate') }}</x-filament::button>
                            <x-filament::button size="sm" color="danger" wire:click="revoke({{ $key->id }})">{{ __('api.keys_revoke') }}</x-filament::button>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-filament-panels::page>
