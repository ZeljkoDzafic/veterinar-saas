<x-filament-panels::page>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <select wire:model.live="template" class="fi-input rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-transparent" aria-label="{{ __('statutory.template') }}">
                @foreach ($templates as $key => $tpl)
                    <option value="{{ $key }}">{{ __($tpl->titleKey) }}</option>
                @endforeach
            </select>
            <select wire:model.live="period" class="fi-input rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-transparent" aria-label="{{ __('statutory.period') }}">
                @foreach (['this_month', 'last_month', 'this_year'] as $option)
                    <option value="{{ $option }}">{{ __('statutory.period_'.$option) }}</option>
                @endforeach
            </select>
        </div>

        @unless ($table['official'])
            <div class="rounded-lg border border-amber-400 bg-amber-50 p-3 text-sm font-semibold text-amber-900" data-unconfirmed-banner>
                {{ __('statutory.unconfirmed_notice') }}
            </div>
        @endunless

        <h2 class="text-lg font-semibold">{{ __($current->titleKey) }} · {{ $from->format('d.m.Y') }} – {{ $to->format('d.m.Y') }}</h2>

        <table class="w-full text-left text-sm" data-statutory-table>
            <thead>
                <tr>
                    @foreach ($columnLabels as $label)
                        <th class="border-b border-gray-200 px-3 py-2 font-semibold">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($table['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td class="border-b border-gray-100 px-3 py-2">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td class="px-3 py-6 text-gray-500" colspan="{{ count($table['columns']) }}">{{ __('statutory.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
