<x-filament-panels::page>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="block text-sm">{{ __('reports.stock.from_date') }}
            <input type="date" wire:model.live="from" class="block w-full rounded border p-2">
        </label>
        <label class="block text-sm">{{ __('reports.stock.to_date') }}
            <input type="date" wire:model.live="to" class="block w-full rounded border p-2">
        </label>
    </div>

    @php($s = $this->summary())
    <h3 class="mt-4 text-base font-semibold">{{ __('deposits.report.deposits') }}</h3>
    <table class="w-full text-sm" data-testid="report-deposits">
        <thead><tr><th>{{ __('deposits.status') }}</th><th>{{ __('deposits.report.count') }}</th><th>{{ __('deposits.amount') }}</th></tr></thead>
        <tbody>
        @forelse ($s['deposits'] as $d)
            <tr><td>{{ __('deposits.statuses.'.$d['status']) }}</td><td>{{ $d['count'] }}</td><td>{{ $d['amount'] }} {{ $d['currency'] }}</td></tr>
        @empty
            <tr><td colspan="3">{{ __('deposits.report.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="mt-2 text-sm" data-testid="report-open">{{ __('deposits.report.open', ['pending' => $s['deposits_open']['pending'], 'refund' => $s['deposits_open']['refund_pending']]) }}</p>

    <h3 class="mt-4 text-base font-semibold">{{ __('deposits.report.packages') }}</h3>
    <table class="w-full text-sm" data-testid="report-packages">
        <thead><tr><th>{{ __('deposits.status') }}</th><th>{{ __('deposits.report.count') }}</th><th>{{ __('deposits.report.paid') }}</th></tr></thead>
        <tbody>
        @forelse ($s['packages'] as $p)
            <tr><td>{{ __('packages.statuses.'.$p['status']) }}</td><td>{{ $p['count'] }}</td><td>{{ $p['paid'] }} {{ $p['currency'] }}</td></tr>
        @empty
            <tr><td colspan="3">{{ __('deposits.report.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="mt-2 text-sm" data-testid="report-sessions">{{ __('deposits.report.sessions', ['used' => $s['package_sessions']['used'], 'left' => $s['package_sessions']['left'], 'expiring' => $s['packages_expiring']]) }}</p>
    <p class="mt-2 text-sm">{{ __('deposits.report.credit_notes', ['n' => $s['credit_note_drafts']]) }}</p>
    <p class="mt-2 text-xs opacity-70">{{ __('deposits.report.note') }}</p>
</x-filament-panels::page>
