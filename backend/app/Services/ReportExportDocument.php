<?php

namespace App\Services;

/**
 * One canonical, bounded long-form document for CSV, XLSX and PDF.
 * Only code-owned report sections/metric keys are projected. No arbitrary
 * column selection, raw detail rows, evidence, emails or SQL from a caller.
 */
final class ReportExportDocument
{
    public const MAX_ROWS = 2500;
    public const MAX_TEXT_BYTES = 4096;

    public function build(array $report, string $areaLabel): array
    {
        $filters = $report['filters'];
        $selection = $report['selection'];
        $registry = app(ReportFilters::class);
        $title = __('inspectra-ui.exp_title');
        $type = $registry->typeOptions()[$selection['report_type']];
        $level = $registry->levelOptions()[$selection['location_level']];
        $rows = [];
        $meta = __('inspectra-ui.exp_metadata');
        $add = function (string $section, string $sectionLabel, string $groupId, string $group, string $key, string $label, mixed $value, string $unit = '') use (&$rows): void {
            abort_if(count($rows) >= self::MAX_ROWS, 422, __('inspectra-ui.exp_limit'));
            $row = [$section, $sectionLabel, $groupId, $group, $key, $label, $value, $unit];
            foreach ($row as $cell) {
                if (is_string($cell)) {
                    abort_if(!mb_check_encoding($cell, 'UTF-8') || strlen($cell) > self::MAX_TEXT_BYTES, 422, __('inspectra-ui.exp_limit'));
                } else {
                    abort_unless($cell === null || is_int($cell) || (is_float($cell) && is_finite($cell)), 422);
                }
            }
            $rows[] = $row;
        };
        $metrics = static function (string $section, string $sectionLabel, string $groupId, string $group, array $data, array $fields) use ($add): void {
            foreach ($fields as $key => $label) {
                // No permissive fallback: a broken source contract is an error.
                abort_unless(array_key_exists($key, $data), 500);
                $value = $data[$key];
                if (is_bool($value)) {
                    $value = (int) $value;
                }
                abort_unless($value === null || is_int($value) || is_float($value), 500);
                $rate = str_ends_with($key, '_rate') || $key === 'assessment_coverage';
                $add($section, $sectionLabel, $groupId, $group, $key, $label, $value, $rate ? '%' : '');
            }
        };
        $note = static function (string $section, string $sectionLabel, string $key, string $message) use ($add): void {
            $add($section, $sectionLabel, '', '', $key, __('inspectra-ui.exp_note'), $message);
        };
        foreach ([
            'report_type' => [__('inspectra-ui.perf_report_type'), $type],
            'from_utc' => [__('inspectra-ui.from'), $filters['from']],
            'to_utc' => [__('inspectra-ui.to'), $filters['to']],
            'area_id' => [__('inspectra-ui.exp_area_id'), $filters['area']],
            'area_label' => [__('inspectra-ui.area'), $areaLabel],
            'location_level' => [__('inspectra-ui.perf_location_level'), $level],
            'as_of_utc' => [__('inspectra-ui.exp_as_of'), $report['as_of'].' UTC'],
            'cohorts' => [__('inspectra-ui.exp_note'), __('inspectra-ui.perf_executive_help')],
            'rates' => [__('inspectra-ui.exp_note'), __('inspectra-ui.perf_rates_help')],
            'current_scope' => [__('inspectra-ui.exp_note'), __('inspectra-ui.exp_scope_help')],
            'limits' => [__('inspectra-ui.exp_note'), __('inspectra-ui.exp_rows_help')],
        ] as $key => [$label, $value]) {
            $add('meta', $meta, '', '', $key, $label, $value);
        }

        $show = static fn (string $section): bool => ReportFilters::includes($selection, $section);
        $summary = __('inspectra-ui.exp_summary');
        $taskFields = [
            'due' => __('inspectra-ui.kpi_tasks_due'),
            'approved_completed' => __('inspectra-ui.kpi_approved'),
            'on_time_rate' => __('inspectra-ui.kpi_on_time_rate'),
            'overdue' => __('inspectra-ui.perf_task_overdue'),
            'on_time' => __('inspectra-ui.kpi_on_time'),
            'late' => __('inspectra-ui.kpi_late'),
            'future_due' => __('inspectra-ui.kpi_future_due'),
            'cancelled' => __('inspectra-ui.kpi_cancelled'),
            'pending' => __('inspectra-ui.kpi_pending'),
            'in_progress' => __('inspectra-ui.kpi_in_progress'),
            'submitted' => __('inspectra-ui.kpi_submitted'),
            'completion_unknown' => __('inspectra-ui.kpi_completion_unknown'),
            'unknown_status' => __('inspectra-ui.kpi_unknown_status'),
        ];
        $priorityFields = [
            'open_critical' => __('inspectra-ui.ops_open_critical'),
            'open_high' => __('inspectra-ui.ops_open_high'),
            'sla_overdue' => __('inspectra-ui.ops_sla_overdue'),
            'task_overdue' => __('inspectra-ui.perf_task_overdue'),
        ];

        if ($show('executive')) {
            $section = __('inspectra-ui.perf_executive');
            $data = [
                'assets_active' => $report['inventory']['active'],
                'assets_high_critical' => $report['readiness']['with_high_critical'],
                'task_overdue' => $report['tasks']['overdue'],
                'open_critical' => $report['findings']['open_critical'],
                'wo_outstanding' => $report['work_orders']['outstanding'],
                'sla_overdue' => $report['work_orders']['sla_overdue'],
                'assessment_coverage' => $report['readiness']['assessment_coverage'],
                'on_time_rate' => $report['tasks']['on_time_rate'],
                'closure_rate' => $report['findings']['closure_rate'],
                'sla_rate' => $report['work_orders']['sla_rate'],
            ];
            $metrics('executive', $section, '', $summary, $data, [
                'assets_active' => __('inspectra-ui.kpi_active_assets'),
                'assets_high_critical' => __('inspectra-ui.ops_assets_high_critical'),
                'task_overdue' => __('inspectra-ui.perf_task_overdue'),
                'open_critical' => __('inspectra-ui.ops_open_critical'),
                'wo_outstanding' => __('inspectra-ui.ops_outstanding'),
                'sla_overdue' => __('inspectra-ui.ops_sla_overdue'),
                'assessment_coverage' => __('inspectra-ui.ops_assessment_coverage'),
                'on_time_rate' => __('inspectra-ui.kpi_on_time_rate'),
                'closure_rate' => __('inspectra-ui.closure'),
                'sla_rate' => __('inspectra-ui.ops_sla_rate'),
            ]);
            $section = __('inspectra-ui.perf_priority');
            $note('priority', $section, 'scope', __('inspectra-ui.perf_priority_help', ['level' => $level]));
            foreach ($report['priority'] as $row) {
                $metrics('priority', $section, (string) $row['id'], $row['label'], $row, $priorityFields);
            }
            if ($report['priority'] === []) {
                $note('priority', $section, 'empty', __('inspectra-ui.perf_no_priority'));
            }
        }

        if ($show('inventory')) {
            $section = __('inspectra-ui.kpi_inventory');
            $metrics('inventory', $section, '', $summary, $report['inventory'], [
                'total' => __('inspectra-ui.kpi_total_assets'),
                'active' => __('inspectra-ui.kpi_active_assets'),
                'inactive' => __('inspectra-ui.kpi_inactive_assets'),
            ]);
            $section = __('inspectra-ui.ops_readiness');
            $note('readiness', $section, 'scope', __('inspectra-ui.ops_readiness_help'));
            $metrics('readiness', $section, '', $summary, $report['readiness'], [
                'active_assets' => __('inspectra-ui.kpi_active_assets'),
                'assessment_coverage' => __('inspectra-ui.ops_assessment_coverage'),
                'unassessed' => __('inspectra-ui.ops_no_approval'),
                'assessed_no_open' => __('inspectra-ui.ops_assessed_no_open'),
                'assessed_open' => __('inspectra-ui.ops_assessed_open'),
                'assessed_unknown_findings' => __('inspectra-ui.ops_assessed_unknown'),
                'with_open_findings' => __('inspectra-ui.ops_assets_open'),
                'with_high_critical' => __('inspectra-ui.ops_assets_high_critical'),
                'unknown_finding_assets' => __('inspectra-ui.exp_unknown_finding_assets'),
            ]);
            $section = __('inspectra-ui.ops_inventory_by_type');
            foreach ($report['asset_types']['rows'] as $i => $row) {
                // Source type grouping exposes names, not type IDs. Ordinal
                // identifies the displayed row within this file only.
                $metrics('asset_types', $section, 'row-'.($i + 1), $row['category'].' / '.$row['type'], $row, [
                    'total' => __('inspectra-ui.kpi_total_assets'),
                    'active' => __('inspectra-ui.kpi_active_assets'),
                    'inactive' => __('inspectra-ui.kpi_inactive_assets'),
                ]);
            }
            if ($report['asset_types']['truncated']) {
                $note('asset_types', $section, 'truncated', __('inspectra-ui.ops_type_limit'));
            }
            if ($report['asset_types']['rows'] === []) {
                $note('asset_types', $section, 'empty', __('inspectra-ui.kpi_no_assets'));
            }
        }

        if ($show('inspections')) {
            $section = __('inspectra-ui.kpi_inspections');
            $metrics('inspections', $section, '', $summary, $report['tasks'], $taskFields);
            $note('inspections', $section, 'rate_definition', __('inspectra-ui.kpi_rate_help'));
            $section = __('inspectra-ui.ops_trend');
            foreach ($report['trend'] as $row) {
                $metrics('trend', $section, $row['month'], $row['month'], $row, $taskFields);
            }
        }

        if ($show('findings')) {
            $section = __('inspectra-ui.ops_findings');
            $metrics('findings', $section, '', $summary, $report['findings'], [
                'total' => __('inspectra-ui.perf_findings_total'),
                'open_count' => __('inspectra-ui.perf_findings_open'),
                'closed_count' => __('inspectra-ui.closed'),
                'closure_rate' => __('inspectra-ui.closure'),
                'open_high' => __('inspectra-ui.ops_open_high'),
                'open_critical' => __('inspectra-ui.ops_open_critical'),
                'unknown_status' => __('inspectra-ui.ops_unknown_status'),
                'unknown_severity' => __('inspectra-ui.ops_unknown_severity'),
                'future_opened' => __('inspectra-ui.ops_future_opened'),
                'unclassified' => __('inspectra-ui.ops_unclassified'),
                'low_count' => __('inspectra-ui.ops_low'),
                'medium_count' => __('inspectra-ui.ops_medium'),
                'high_count' => __('inspectra-ui.ops_high'),
                'critical_count' => __('inspectra-ui.ops_critical'),
                'age_0_7' => __('inspectra-ui.ops_age_0_7'),
                'age_8_30' => __('inspectra-ui.ops_age_8_30'),
                'age_31_90' => __('inspectra-ui.ops_age_31_90'),
                'age_91_plus' => __('inspectra-ui.ops_age_91_plus'),
            ]);
        }

        if ($show('work_orders')) {
            $section = __('inspectra-ui.ops_work_orders');
            $metrics('work_orders', $section, '', $summary, $report['work_orders'], [
                'orders_count' => __('inspectra-ui.ops_order_count'),
                'items' => __('inspectra-ui.ops_item_count'),
                'assigned_count' => __('inspectra-ui.ops_assigned'),
                'in_progress_count' => __('inspectra-ui.kpi_in_progress'),
                'outstanding' => __('inspectra-ui.ops_outstanding'),
                'verified_count' => __('inspectra-ui.ops_verified'),
                'remediated_count' => __('inspectra-ui.ops_remediated'),
                'awaiting_verification' => __('inspectra-ui.ops_awaiting_verification'),
                'verification_unknown' => __('inspectra-ui.ops_verification_unknown'),
                'unknown_status' => __('inspectra-ui.ops_unknown_status'),
                'sla_rate' => __('inspectra-ui.ops_sla_rate'),
                'sla_overdue' => __('inspectra-ui.ops_sla_overdue'),
                'sla_eligible' => __('inspectra-ui.ops_sla_eligible'),
                'sla_on_time' => __('inspectra-ui.ops_sla_on_time'),
                'sla_late' => __('inspectra-ui.ops_sla_late'),
                'unconfigured' => __('inspectra-ui.ops_sla_unconfigured'),
                'sla_unknown' => __('inspectra-ui.ops_sla_unknown'),
                'recorded_breach' => __('inspectra-ui.ops_recorded_breach'),
                'after_original_deadline' => __('inspectra-ui.ops_after_original'),
                'extended_items' => __('inspectra-ui.ops_extended'),
                'rework_items' => __('inspectra-ui.ops_rework'),
            ]);
            $note('work_orders', $section, 'sla_definition', __('inspectra-ui.ops_sla_help'));
        }

        $rollup = [
            'task_due' => __('inspectra-ui.kpi_tasks_due'),
            'task_approved' => __('inspectra-ui.kpi_approved'),
            'task_rate' => __('inspectra-ui.kpi_on_time_rate'),
            'task_overdue' => __('inspectra-ui.perf_task_overdue'),
            'wo_items' => __('inspectra-ui.ops_item_count'),
            'wo_outstanding' => __('inspectra-ui.ops_outstanding'),
            'wo_verified' => __('inspectra-ui.ops_verified'),
            'sla_overdue' => __('inspectra-ui.ops_sla_overdue'),
            'sla_rate' => __('inspectra-ui.ops_sla_rate'),
            'anomaly' => __('inspectra-ui.ops_anomaly_label'),
        ];
        if ($show('location')) {
            $section = __('inspectra-ui.perf_location');
            $note('location', $section, 'scope', __('inspectra-ui.perf_location_help', ['level' => $level]));
            foreach ($report['location']['rows'] as $row) {
                $metrics('location', $section, (string) $row['id'], $row['label'], $row, [
                    'assets_total' => __('inspectra-ui.kpi_total_assets'),
                    'assets_active' => __('inspectra-ui.kpi_active_assets'),
                    'findings_total' => __('inspectra-ui.perf_findings_total'),
                    'findings_open' => __('inspectra-ui.perf_findings_open'),
                    'open_critical' => __('inspectra-ui.ops_open_critical'),
                    'open_high' => __('inspectra-ui.ops_open_high'),
                ] + $rollup);
            }
            if ($report['location']['truncated']) {
                $note('location', $section, 'truncated', __('inspectra-ui.perf_location_limit'));
            }
            if ($report['location']['rows'] === []) {
                $note('location', $section, 'empty', __('inspectra-ui.perf_no_location'));
            }
        }
        if ($show('pic')) {
            $section = __('inspectra-ui.perf_pic');
            $note('pic', $section, 'scope', __('inspectra-ui.perf_pic_help'));
            foreach ($report['pic']['rows'] as $row) {
                $label = match ($row['kind']) {
                    'unassigned' => __('inspectra-ui.perf_unassigned'),
                    'unavailable' => __('inspectra-ui.perf_unavailable_pic'),
                    'member' => $row['label'],
                };
                $metrics('pic', $section, (string) $row['id'], $label, $row, [
                    'task_open' => __('inspectra-ui.perf_task_open'),
                    'task_cancelled' => __('inspectra-ui.kpi_cancelled'),
                ] + $rollup);
            }
            if ($report['pic']['truncated']) {
                $note('pic', $section, 'truncated', __('inspectra-ui.perf_pic_limit'));
            }
            if ($report['pic']['rows'] === []) {
                $note('pic', $section, 'empty', __('inspectra-ui.perf_no_pic'));
            }
        }

        return [
            'title' => $title,
            'as_of' => $report['as_of'],
            'selection' => $selection,
            'headers' => [
                __('inspectra-ui.exp_section_code'), __('inspectra-ui.exp_section'),
                __('inspectra-ui.exp_group_id'), __('inspectra-ui.exp_group'),
                __('inspectra-ui.exp_metric_code'), __('inspectra-ui.exp_metric'),
                __('inspectra-ui.exp_value'), __('inspectra-ui.exp_unit'),
            ],
            'rows' => $rows,
        ];
    }
}
