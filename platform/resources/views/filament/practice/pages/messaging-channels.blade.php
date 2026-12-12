<x-filament-panels::page>
    <p>{{ __('messaging.admin.intro') }}</p>

    <table class="w-full text-sm">
        <tbody>
        @foreach ($this->channels() as $channel)
            <tr data-testid="channel-{{ $channel['key'] }}">
                <td class="py-2 font-medium">{{ $channel['name'] }}</td>
                <td>{{ $channel['platform_ready'] ? __('messaging.admin.platform_on') : __('messaging.admin.platform_off') }}</td>
                <td>
                    <label>
                        <input type="checkbox" wire:click="toggle('{{ $channel['key'] }}')" @checked($channel['enabled'])>
                        {{ __('messaging.admin.enabled') }}
                    </label>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</x-filament-panels::page>
