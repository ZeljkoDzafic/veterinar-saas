<x-filament-panels::page>
    {{ $this->content }}

    @if ($channelLink)
        <div class="fi-section p-4 mt-4 rounded-xl ring-1 ring-gray-950/10" data-testid="channel-link">
            <p class="font-semibold">{{ __('messaging.admin.link_title') }}: {{ __('messaging.names.'.$channelLinkChannel) }}</p>
            <p class="text-sm">{{ __('messaging.admin.link_help') }}</p>
            <p class="break-all"><code data-testid="channel-link-url">{{ $channelLink }}</code></p>
            <div class="mt-2" style="max-width: 240px">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(1)->generate($channelLink) !!}</div>
        </div>
    @endif
</x-filament-panels::page>
