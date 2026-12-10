<x-filament-panels::page>
    <p>{{ __('retention.intro') }}</p>
    <p><strong>{{ $applying ? __('retention.mode_apply') : __('retention.mode_dry_run') }}</strong></p>

    <table class="w-full text-sm">
        <thead><tr>
            <th>{{ __('retention.practice') }}</th><th>{{ __('retention.marked') }}</th><th>{{ __('retention.eligible') }}</th>
            <th>{{ __('retention.flagged') }}</th><th>{{ __('retention.next') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr data-org="{{ $row['organization_id'] }}">
                <td>{{ $row['organization'] }}</td><td>{{ $row['marked'] }}</td><td>{{ $row['eligible'] }}</td>
                <td>{{ $row['flagged'] }}</td><td>{{ $row['next_retain_until'] ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('retention.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</x-filament-panels::page>
