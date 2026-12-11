<x-filament-widgets::widget>
    <x-filament::section :heading="__('app.schedule_title')" :description="__('app.schedule_description')" icon="heroicon-o-calendar-days">
        @php($rows = $this->getRows())
        @if($rows->isEmpty())
            <div class="mv-empty">
                @include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal'])
                <strong>{{ __('app.schedule_empty_title') }}</strong>
                <span>{{ __('app.schedule_empty_text') }}</span>
            </div>
        @else
            <div class="mv-sched">
                @foreach($rows as $row)
                    <div class="mv-sched-row">
                        <div class="av">@include('brand.animal', ['type' => $row['type'], 'class' => 'mv-animal'])</div>
                        <div>
                            <a @if($row['url']) href="{{ $row['url'] }}" @endif>
                                <p class="mv-strip-label"><span>{{ $row['name'] }}@if($row['overdue'])<span class="mv-late">{{ __('app.schedule_overdue') }}</span>@endif</span><small>{{ $row['owner'] }}@if($row['next']) · {{ $row['next'] }}@endif</small></p>
                            </a>
                            <x-brand.strip :cells="$row['cells']" :label="__('app.tape_label').': '.$row['name']" />
                        </div>
                    </div>
                @endforeach
            </div>
            <ul class="mv-legend">
                <li><i></i>{{ __('app.legend_done') }}</li><li><i class="due"></i>{{ __('app.legend_due') }}</li><li><i class="plan"></i>{{ __('app.legend_plan') }}</li>
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
