<x-filament::section icon="heroicon-o-presentation-chart-line" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.perf_executive') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.perf_executive_help') }}</p>
    <div class="inspectra-ui inspectra-metric-grid">
        <x-inspectra.metric :label="__('inspectra-ui.kpi_active_assets')" :value="$report['inventory']['active']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assets_high_critical')" :value="$report['readiness']['with_high_critical']" />
        <x-inspectra.metric :label="__('inspectra-ui.perf_task_overdue')" :value="$report['tasks']['overdue']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_open_critical')" :value="$report['findings']['open_critical']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_outstanding')" :value="$report['work_orders']['outstanding']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_sla_overdue')" :value="$report['work_orders']['sla_overdue']" />
    </div>
    @if($report['tasks']['completion_unknown'] || $report['tasks']['unknown_status'] || $report['findings']['unknown_status'] || $report['findings']['unknown_severity'] || $report['findings']['future_opened'] || $report['work_orders']['sla_unknown'] || $report['work_orders']['verification_unknown'] || $report['work_orders']['unknown_status'] || $report['readiness']['unknown_finding_assets'])
        <p role="alert" class="font-semibold text-sm mt-3">{{ __('inspectra-ui.perf_anomaly_help') }}</p>
    @endif

    <h3 class="font-semibold mt-5 mb-2">{{ __('inspectra-ui.perf_rates') }}</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach([
            [__('inspectra-ui.ops_assessment_coverage'), $report['readiness']['assessment_coverage']],
            [__('inspectra-ui.kpi_on_time_rate'), $report['tasks']['on_time_rate']],
            [__('inspectra-ui.closure'), $report['findings']['closure_rate']],
            [__('inspectra-ui.ops_sla_rate'), $report['work_orders']['sla_rate']],
        ] as [$label, $rate])
            <div class="min-w-0">
                <div class="flex justify-between gap-3 text-sm mb-1">
                    <span>{{ $label }}</span>
                    <strong class="whitespace-nowrap">{{ \App\Support\Ui\LocaleFormat::percent($rate) }}</strong>
                </div>
                @if($rate !== null)
                    <progress class="block w-full" max="100" value="{{ $rate }}" aria-label="{{ $label }}">{{ \App\Support\Ui\LocaleFormat::percent($rate) }}</progress>
                @endif
            </div>
        @endforeach
    </div>
    <p class="text-sm mt-2">{{ __('inspectra-ui.perf_rates_help') }}</p>

    <h3 class="font-semibold mt-5 mb-2">{{ __('inspectra-ui.perf_priority') }}</h3>
    <p class="text-sm mb-2">{{ __('inspectra-ui.perf_priority_help', ['level' => $levelOptions[$report['selection']['location_level']]]) }}</p>
    @if($report['priority'] === [])
        <x-inspectra.empty-state :message="__('inspectra-ui.perf_no_priority')" />
    @else
        <div class="overflow-x-auto">
            <table class="inspectra-data-table w-full text-sm">
                <thead><tr>
                    <th scope="col" class="text-left p-2">{{ __('inspectra-ui.perf_location') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.ops_open_critical') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.ops_open_high') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.ops_sla_overdue') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.perf_task_overdue') }}</th>
                    @if($report['selection']['location_level'] === 'area')
                        <th scope="col" class="p-2">{{ __('inspectra-ui.perf_drill_down') }}</th>
                    @endif
                </tr></thead>
                <tbody>
                @foreach($report['priority'] as $row)
                    <tr class="border-t">
                        <th scope="row" class="text-left p-2 break-words">{{ $row['label'] }}</th>
                        @foreach(['open_critical','open_high','sla_overdue','task_overdue'] as $key)
                            <td class="text-right p-2">{{ \App\Support\Ui\LocaleFormat::number($row[$key]) }}</td>
                        @endforeach
                        @if($report['selection']['location_level'] === 'area')
                            <td class="p-2">
                                @if($report['filters']['area'] !== $row['id'])
                                    <x-filament::button size="xs" color="gray" wire:click="focusArea({{ \Illuminate\Support\Js::from($row['id']) }})">{{ __('inspectra-ui.perf_focus_area') }}</x-filament::button>
                                @else
                                    <span>{{ __('inspectra-ui.perf_current_area') }}</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-filament::section>
