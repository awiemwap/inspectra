@php
    $readiness = $report['readiness'];
    $findings = $report['findings'];
    $work = $report['work_orders'];
@endphp

@if($show('inventory'))
<x-filament::section icon="heroicon-o-chart-bar-square" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.ops_readiness') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.ops_readiness_help') }}</p>
    @if($readiness['active_assets'] === 0)
        <x-inspectra.empty-state :message="__('inspectra-ui.ops_no_active_assets')" />
    @endif
    @if($readiness['unknown_finding_assets'])
        <p role="alert" class="text-sm font-semibold mb-3">{{ __('inspectra-ui.ops_readiness_anomaly') }}</p>
    @endif
    <div class="inspectra-ui inspectra-metric-grid">
        <x-inspectra.metric :label="__('inspectra-ui.kpi_active_assets')" :value="$readiness['active_assets']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assessment_coverage')" :value="$readiness['assessment_coverage']" :percentage="true" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_no_approval')" :value="$readiness['unassessed']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assessed_no_open')" :value="$readiness['assessed_no_open']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assessed_open')" :value="$readiness['assessed_open']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assessed_unknown')" :value="$readiness['assessed_unknown_findings']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assets_open')" :value="$readiness['with_open_findings']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_assets_high_critical')" :value="$readiness['with_high_critical']" />
    </div>
    <p class="text-sm mt-3">{{ __('inspectra-ui.ops_risk_overlay_help') }}</p>

    <h3 class="font-semibold mt-6 mb-2">{{ __('inspectra-ui.ops_inventory_by_type') }}</h3>
    @if($report['asset_types']['rows'] === [])
        <x-inspectra.empty-state :message="__('inspectra-ui.kpi_no_assets')" />
    @else
        <div class="overflow-x-auto">
            <table class="inspectra-data-table w-full text-sm">
                <thead><tr>
                    <th scope="col" class="text-left p-2">{{ __('inspectra-ui.ops_category') }}</th>
                    <th scope="col" class="text-left p-2">{{ __('inspectra-ui.ops_type') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_total_assets') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_active_assets') }}</th>
                    <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_inactive_assets') }}</th>
                </tr></thead>
                <tbody>
                @foreach($report['asset_types']['rows'] as $row)
                    <tr class="border-t">
                        <td class="p-2 break-words">{{ $row['category'] }}</td>
                        <td class="p-2 break-words">{{ $row['type'] }}</td>
                        <td class="text-right p-2">{{ \App\Support\Ui\LocaleFormat::number($row['total']) }}</td>
                        <td class="text-right p-2">{{ \App\Support\Ui\LocaleFormat::number($row['active']) }}</td>
                        <td class="text-right p-2">{{ \App\Support\Ui\LocaleFormat::number($row['inactive']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($report['asset_types']['truncated'])
            <p class="text-sm mt-2">{{ __('inspectra-ui.ops_type_limit') }}</p>
        @endif
    @endif
</x-filament::section>
@endif

@if($show('inspections'))
<x-filament::section icon="heroicon-o-chart-bar-square" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.ops_trend') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.ops_trend_help') }}</p>
    @if($report['tasks']['total'] === 0)
        <x-inspectra.empty-state :message="__('inspectra-ui.kpi_no_tasks')" />
    @endif
    <div class="overflow-x-auto">
        <table class="inspectra-data-table w-full text-sm">
            <thead><tr>
                <th scope="col" class="text-left p-2">{{ __('inspectra-ui.ops_month') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_tasks_due') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_approved') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_on_time') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_late') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.overdue') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_future_due') }}</th>
                <th scope="col" class="text-right p-2">{{ __('inspectra-ui.kpi_cancelled') }}</th>
                <th scope="col" class="text-left p-2">{{ __('inspectra-ui.kpi_on_time_rate') }}</th>
            </tr></thead>
            <tbody>
            @foreach($report['trend'] as $row)
                <tr class="border-t">
                    <th scope="row" class="text-left whitespace-nowrap p-2">{{ $row['month'] }}</th>
                    @foreach(['due','approved_completed','on_time','late','overdue','future_due','cancelled'] as $key)
                        <td class="text-right p-2">{{ \App\Support\Ui\LocaleFormat::number($row[$key]) }}</td>
                    @endforeach
                    <td class="p-2 whitespace-nowrap">
                        {{ \App\Support\Ui\LocaleFormat::percent($row['on_time_rate']) }}
                        @if($row['on_time_rate'] !== null)
                            <progress class="block w-full mt-1" max="100" value="{{ $row['on_time_rate'] }}" aria-label="{{ __('inspectra-ui.kpi_on_time_rate') }}">{{ \App\Support\Ui\LocaleFormat::percent($row['on_time_rate']) }}</progress>
                        @endif
                        @if($row['completion_unknown'] || $row['unknown_status'])
                            <p class="text-xs">{{ __('inspectra-ui.ops_anomaly_label') }}</p>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>
@endif

@if($show('findings'))
<x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.ops_findings') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.ops_findings_help', ['from' => $report['filters']['from'], 'to' => $report['filters']['to']]) }}</p>
    @if($findings['total'] === 0)
        <x-inspectra.empty-state :message="__('inspectra-ui.ops_no_findings')" />
    @endif
    @if($findings['unknown_status'] || $findings['unknown_severity'] || $findings['future_opened'])
        <p role="alert" class="text-sm font-semibold mb-3">{{ __('inspectra-ui.ops_findings_anomaly') }}</p>
    @endif
    <div class="inspectra-ui inspectra-metric-grid">
        <x-inspectra.metric :label="__('inspectra-ui.total')" :value="$findings['total']" />
        <x-inspectra.metric :label="__('inspectra-ui.open')" :value="$findings['open_count']" />
        <x-inspectra.metric :label="__('inspectra-ui.closed')" :value="$findings['closed_count']" />
        <x-inspectra.metric :label="__('inspectra-ui.closure')" :value="$findings['closure_rate']" :percentage="true" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_open_high')" :value="$findings['open_high']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_open_critical')" :value="$findings['open_critical']" />
        @if($findings['unknown_status'])
            <x-inspectra.metric :label="__('inspectra-ui.ops_unknown_status')" :value="$findings['unknown_status']" />
        @endif
        @if($findings['future_opened'])
            <x-inspectra.metric :label="__('inspectra-ui.ops_future_opened')" :value="$findings['future_opened']" />
        @endif
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div>
            <h3 class="font-semibold mb-2">{{ __('inspectra-ui.ops_severity_distribution') }}</h3>
            <dl class="divide-y">
                @foreach([
                    __('inspectra-ui.ops_unclassified') => 'unclassified',
                    __('inspectra-ui.ops_low') => 'low_count',
                    __('inspectra-ui.ops_medium') => 'medium_count',
                    __('inspectra-ui.ops_high') => 'high_count',
                    __('inspectra-ui.ops_critical') => 'critical_count',
                    __('inspectra-ui.ops_unknown_severity') => 'unknown_severity',
                ] as $label => $key)
                    <div class="flex items-center justify-between gap-3 py-2">
                        <dt>{{ $label }}</dt><dd class="font-semibold">{{ \App\Support\Ui\LocaleFormat::number($findings[$key]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        <div>
            <h3 class="font-semibold mb-2">{{ __('inspectra-ui.ops_aging') }}</h3>
            <dl class="divide-y">
                @foreach([
                    __('inspectra-ui.ops_age_0_7') => 'age_0_7',
                    __('inspectra-ui.ops_age_8_30') => 'age_8_30',
                    __('inspectra-ui.ops_age_31_90') => 'age_31_90',
                    __('inspectra-ui.ops_age_91_plus') => 'age_91_plus',
                ] as $label => $key)
                    <div class="flex items-center justify-between gap-3 py-2">
                        <dt>{{ $label }}</dt><dd class="font-semibold">{{ \App\Support\Ui\LocaleFormat::number($findings[$key]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>
</x-filament::section>
@endif

@if($show('work_orders'))
<x-filament::section icon="heroicon-o-wrench-screwdriver" icon-color="primary" icon-size="md">
    <x-slot name="heading">{{ __('inspectra-ui.ops_work_orders') }}</x-slot>
    <p class="text-sm mb-3">{{ __('inspectra-ui.ops_work_help', ['from' => $report['filters']['from'], 'to' => $report['filters']['to']]) }}</p>
    @if($work['items'] === 0)
        <x-inspectra.empty-state :message="__('inspectra-ui.ops_no_work')" />
    @endif
    @if($work['verification_unknown'] || $work['unknown_status'] || $work['sla_unknown'])
        <p role="alert" class="text-sm font-semibold mb-3">{{ __('inspectra-ui.ops_work_anomaly') }}</p>
    @endif
    <div class="inspectra-ui inspectra-metric-grid">
        <x-inspectra.metric :label="__('inspectra-ui.ops_order_count')" :value="$work['orders_count']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_item_count')" :value="$work['items']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_outstanding')" :value="$work['outstanding']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_verified')" :value="$work['verified_count']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_remediated')" :value="$work['remediated_count']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_awaiting_verification')" :value="$work['awaiting_verification']" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_sla_rate')" :value="$work['sla_rate']" :percentage="true" />
        <x-inspectra.metric :label="__('inspectra-ui.ops_sla_overdue')" :value="$work['sla_overdue']" />
    </div>
    <p class="text-sm mt-3">{{ __('inspectra-ui.ops_sla_help') }}</p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div>
            <h3 class="font-semibold mb-2">{{ __('inspectra-ui.ops_item_status') }}</h3>
            <dl class="divide-y">
                @foreach([
                    __('inspectra-ui.ops_assigned') => 'assigned_count',
                    __('inspectra-ui.kpi_in_progress') => 'in_progress_count',
                    __('inspectra-ui.ops_awaiting_verification') => 'awaiting_verification',
                    __('inspectra-ui.ops_verified') => 'verified_count',
                    __('inspectra-ui.ops_verification_unknown') => 'verification_unknown',
                    __('inspectra-ui.ops_unknown_status') => 'unknown_status',
                ] as $label => $key)
                    <div class="flex justify-between gap-3 py-2"><dt>{{ $label }}</dt><dd class="font-semibold">{{ \App\Support\Ui\LocaleFormat::number($work[$key]) }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div>
            <h3 class="font-semibold mb-2">{{ __('inspectra-ui.ops_sla_breakdown') }}</h3>
            <dl class="divide-y">
                @foreach([
                    __('inspectra-ui.ops_sla_eligible') => 'sla_eligible',
                    __('inspectra-ui.ops_sla_on_time') => 'sla_on_time',
                    __('inspectra-ui.ops_sla_late') => 'sla_late',
                    __('inspectra-ui.ops_sla_unconfigured') => 'unconfigured',
                    __('inspectra-ui.ops_sla_unknown') => 'sla_unknown',
                    __('inspectra-ui.ops_recorded_breach') => 'recorded_breach',
                    __('inspectra-ui.ops_after_original') => 'after_original_deadline',
                    __('inspectra-ui.ops_extended') => 'extended_items',
                    __('inspectra-ui.ops_rework') => 'rework_items',
                ] as $label => $key)
                    <div class="flex justify-between gap-3 py-2"><dt>{{ $label }}</dt><dd class="font-semibold">{{ \App\Support\Ui\LocaleFormat::number($work[$key]) }}</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
</x-filament::section>
@endif
