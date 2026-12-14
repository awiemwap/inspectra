<x-filament-panels::page>
    @php
        $show = static fn (string $section): bool => \App\Services\ReportFilters::includes($report['selection'], $section);
    @endphp
    <x-filament::section icon="heroicon-o-funnel" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.kpi_filters') }}</x-slot>

        <form wire:submit="searchAreas" class="inspectra-filter-bar">
            <label>
                {{ __('inspectra-ui.kpi_search_area') }}
                <input type="search" wire:model="areaSearch" maxlength="100" class="w-full" />
            </label>
            <x-filament::button icon="heroicon-o-magnifying-glass" type="submit" color="gray">{{ __('inspectra-ui.kpi_search') }}</x-filament::button>
        </form>
        @error('areaSearch') <p role="alert" class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror
        @if($areaResults['truncated'])
            <p class="text-sm mt-2">{{ __('inspectra-ui.kpi_area_limit') }}</p>
        @endif

        <form wire:submit="applyFilters" class="inspectra-filter-bar mt-4">
            <label>
                {{ __('inspectra-ui.from') }}
                <input type="date" wire:model="from" required />
            </label>
            <label>
                {{ __('inspectra-ui.to') }}
                <input type="date" wire:model="to" required />
            </label>
            <label class="min-w-0 max-w-full">
                {{ __('inspectra-ui.area') }}
                <select wire:model="area" class="w-full max-w-full">
                    <option value="">{{ __('inspectra-ui.all_areas') }}</option>
                    @foreach($areaResults['options'] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                {{ __('inspectra-ui.perf_report_type') }}
                <select wire:model="reportType" class="w-full">
                    @foreach($reportOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                {{ __('inspectra-ui.perf_location_level') }}
                <select wire:model="locationLevel" class="w-full">
                    @foreach($levelOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <x-filament::button type="submit">{{ __('inspectra-ui.apply') }}</x-filament::button>
            <x-filament::button type="button" color="gray" wire:click="resetFilters">{{ __('inspectra-ui.kpi_reset') }}</x-filament::button>
        </form>
        @foreach(['from', 'to', 'area', 'reportType', 'locationLevel'] as $field)
            @error($field) <p role="alert" class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror
        @endforeach
        <p wire:loading role="status" class="text-sm mt-2">{{ __('inspectra-ui.kpi_loading') }}</p>
        <p class="text-sm mt-3">
            {{ __('inspectra-ui.kpi_as_of', ['time' => $report['as_of']]) }}
            · {{ __('inspectra-ui.perf_applied_report', ['report' => $reportOptions[$report['selection']['report_type']]]) }}
            · {{ __('inspectra-ui.kpi_selected_area', ['area' => $report['filters']['area'] === '' ? __('inspectra-ui.all_areas') : ($areaResults['options'][$report['filters']['area']] ?? __('inspectra-ui.unavailable'))]) }}
        </p>
    </x-filament::section>

    <x-filament::section icon="heroicon-o-document-chart-bar" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.exp_title') }}</x-slot>
        <p class="text-sm mb-3">{{ __('inspectra-ui.exp_download_help') }}</p>
        <form method="POST" action="{{ route('inspectra.reports.download', ['tenant' => $exportScope['tenant']]) }}" class="flex flex-wrap gap-2">
            @csrf
            <input type="hidden" name="scope" value="{{ $exportScope['token'] }}" />
            <x-filament::button type="submit" name="format" value="csv" color="gray">{{ __('inspectra-ui.exp_csv') }}</x-filament::button>
            <x-filament::button type="submit" name="format" value="xlsx" color="gray">{{ __('inspectra-ui.exp_xlsx') }}</x-filament::button>
            <x-filament::button type="submit" name="format" value="pdf" color="gray">{{ __('inspectra-ui.exp_pdf') }}</x-filament::button>
        </form>
    </x-filament::section>

    @if($show('executive'))
        @include('inspectra.performance-executive')
    @endif
    @if($show('inventory'))
    <x-filament::section icon="heroicon-o-cube" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.kpi_inventory') }}</x-slot>
        <p class="text-sm mb-3">{{ __('inspectra-ui.kpi_inventory_help') }}</p>
        @if($report['inventory']['total'] === 0)
            <x-inspectra.empty-state :message="__('inspectra-ui.kpi_no_assets')" />
        @endif
        <div class="inspectra-ui inspectra-metric-grid">
            <x-inspectra.metric :label="__('inspectra-ui.kpi_total_assets')" :value="$report['inventory']['total']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_active_assets')" :value="$report['inventory']['active']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_inactive_assets')" :value="$report['inventory']['inactive']" />
        </div>
    </x-filament::section>

    @endif
    @if($show('inspections'))
    <x-filament::section icon="heroicon-o-clipboard-document-check" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.kpi_inspections') }}</x-slot>
        <p class="text-sm">{{ __('inspectra-ui.kpi_cohort', ['from' => $report['filters']['from'], 'to' => $report['filters']['to']]) }}</p>
        <p class="text-sm mb-3">{{ __('inspectra-ui.kpi_cohort_help') }}</p>
        @if($report['tasks']['total'] === 0)
            <x-inspectra.empty-state :message="__('inspectra-ui.kpi_no_tasks')" />
        @endif
        @if($report['tasks']['completion_unknown'] || $report['tasks']['unknown_status'])
            <p role="alert" class="text-sm font-semibold mb-3">{{ __('inspectra-ui.kpi_anomaly') }}</p>
        @endif
        <div class="inspectra-ui inspectra-metric-grid">
            <x-inspectra.metric :label="__('inspectra-ui.kpi_tasks_due')" :value="$report['tasks']['due']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_approved')" :value="$report['tasks']['approved_completed']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_on_time_rate')" :value="$report['tasks']['on_time_rate']" :percentage="true" />
            <x-inspectra.metric :label="__('inspectra-ui.overdue')" :value="$report['tasks']['overdue']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_on_time')" :value="$report['tasks']['on_time']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_late')" :value="$report['tasks']['late']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_future_due')" :value="$report['tasks']['future_due']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_cancelled')" :value="$report['tasks']['cancelled']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_pending')" :value="$report['tasks']['pending']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_in_progress')" :value="$report['tasks']['in_progress']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_submitted')" :value="$report['tasks']['submitted']" />
            <x-inspectra.metric :label="__('inspectra-ui.kpi_completion_unknown')" :value="$report['tasks']['completion_unknown']" />
            @if($report['tasks']['unknown_status'])
                <x-inspectra.metric :label="__('inspectra-ui.kpi_unknown_status')" :value="$report['tasks']['unknown_status']" />
            @endif
        </div>
        <p class="text-sm mt-3">{{ __('inspectra-ui.kpi_rate_help') }}</p>
        <p class="text-sm">{{ __('inspectra-ui.kpi_overdue_help') }}</p>
        <p class="text-sm">{{ __('inspectra-ui.kpi_na_help') }}</p>
    </x-filament::section>
    @endif
    @include('inspectra.operational-dashboard')
    @include('inspectra.performance-rollups')
</x-filament-panels::page>
