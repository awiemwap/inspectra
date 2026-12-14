@if($show('location'))
<x-filament::section icon="heroicon-o-map-pin" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.perf_location') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.perf_location_help', ['level' => $levelOptions[$report['selection']['location_level']]]) }}</p>
    @if($report['location']['rows'] === [])
        <x-inspectra.empty-state :message="__('inspectra-ui.perf_no_location')" />
    @else
        @php
            $columns = [
                'assets_total' => __('inspectra-ui.kpi_total_assets'),
                'assets_active' => __('inspectra-ui.kpi_active_assets'),
                'task_due' => __('inspectra-ui.kpi_tasks_due'),
                'task_approved' => __('inspectra-ui.kpi_approved'),
                'task_rate' => __('inspectra-ui.kpi_on_time_rate'),
                'task_overdue' => __('inspectra-ui.perf_task_overdue'),
                'findings_total' => __('inspectra-ui.perf_findings_total'),
                'findings_open' => __('inspectra-ui.perf_findings_open'),
                'open_critical' => __('inspectra-ui.ops_open_critical'),
                'open_high' => __('inspectra-ui.ops_open_high'),
                'wo_items' => __('inspectra-ui.ops_item_count'),
                'wo_outstanding' => __('inspectra-ui.ops_outstanding'),
                'wo_verified' => __('inspectra-ui.ops_verified'),
                'sla_overdue' => __('inspectra-ui.ops_sla_overdue'),
                'sla_rate' => __('inspectra-ui.ops_sla_rate'),
            ];
        @endphp
        <div class="overflow-x-auto">
            <table class="inspectra-data-table w-full text-sm">
                <thead><tr>
                    <th scope="col" class="text-left p-2">{{ __('inspectra-ui.perf_location') }}</th>
                    @foreach($columns as $label)
                        <th scope="col" class="text-right p-2">{{ $label }}</th>
                    @endforeach
                    @if($report['selection']['location_level'] === 'area')
                        <th scope="col" class="p-2">{{ __('inspectra-ui.perf_drill_down') }}</th>
                    @endif
                </tr></thead>
                <tbody>
                @foreach($report['location']['rows'] as $row)
                    <tr class="border-t">
                        <th scope="row" class="text-left p-2 break-words">
                            {{ $row['label'] }}
                            @if($row['anomaly'])
                                <span class="block text-xs font-normal">{{ __('inspectra-ui.ops_anomaly_label') }}</span>
                            @endif
                        </th>
                        @foreach($columns as $key => $label)
                            <td class="text-right whitespace-nowrap p-2">
                                {{ in_array($key, ['task_rate','sla_rate'], true) ? \App\Support\Ui\LocaleFormat::percent($row[$key]) : \App\Support\Ui\LocaleFormat::number($row[$key]) }}
                            </td>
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
        @if($report['location']['truncated'])
            <p class="text-sm mt-2">{{ __('inspectra-ui.perf_location_limit') }}</p>
        @endif
    @endif
</x-filament::section>
@endif

@if($show('pic'))
<x-filament::section icon="heroicon-o-user-group" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.perf_pic') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.perf_pic_help') }}</p>
    @if($report['pic']['rows'] === [])
        <x-inspectra.empty-state :message="__('inspectra-ui.perf_no_pic')" />
    @else
        @php
            $columns = [
                'task_due' => __('inspectra-ui.kpi_tasks_due'),
                'task_open' => __('inspectra-ui.perf_task_open'),
                'task_approved' => __('inspectra-ui.kpi_approved'),
                'task_rate' => __('inspectra-ui.kpi_on_time_rate'),
                'task_overdue' => __('inspectra-ui.perf_task_overdue'),
                'task_cancelled' => __('inspectra-ui.kpi_cancelled'),
                'wo_items' => __('inspectra-ui.ops_item_count'),
                'wo_outstanding' => __('inspectra-ui.ops_outstanding'),
                'wo_verified' => __('inspectra-ui.ops_verified'),
                'sla_overdue' => __('inspectra-ui.ops_sla_overdue'),
                'sla_rate' => __('inspectra-ui.ops_sla_rate'),
            ];
        @endphp
        <div class="overflow-x-auto">
            <table class="inspectra-data-table w-full text-sm">
                <thead><tr>
                    <th scope="col" class="text-left p-2">{{ __('inspectra-ui.perf_pic_person') }}</th>
                    @foreach($columns as $label)
                        <th scope="col" class="text-right p-2">{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                @foreach($report['pic']['rows'] as $row)
                    <tr class="border-t">
                        <th scope="row" class="text-left p-2 break-words">
                            @if($row['kind'] === 'unassigned')
                                {{ __('inspectra-ui.perf_unassigned') }}
                            @elseif($row['kind'] === 'unavailable')
                                {{ __('inspectra-ui.perf_unavailable_pic') }}
                            @else
                                {{ $row['label'] }}
                                <span class="block font-normal text-xs">#{{ $row['id'] }}</span>
                            @endif
                            @if($row['anomaly'])
                                <span class="block text-xs font-normal">{{ __('inspectra-ui.ops_anomaly_label') }}</span>
                            @endif
                        </th>
                        @foreach($columns as $key => $label)
                            <td class="text-right whitespace-nowrap p-2">
                                {{ in_array($key, ['task_rate','sla_rate'], true) ? \App\Support\Ui\LocaleFormat::percent($row[$key]) : \App\Support\Ui\LocaleFormat::number($row[$key]) }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($report['pic']['truncated'])
            <p class="text-sm mt-2">{{ __('inspectra-ui.perf_pic_limit') }}</p>
        @endif
    @endif
</x-filament::section>
@endif
