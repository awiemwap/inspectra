<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Code-owned report selection registry. No arbitrary columns, sort clauses,
 * table names, includes, SQL, identity or clock can come from a request.
 */
final class ReportFilters
{
    public const TYPES = ['all', 'executive', 'inventory', 'inspections', 'findings', 'work_orders', 'location', 'pic'];
    public const LEVELS = ['site', 'building', 'floor', 'area'];

    public function selection(mixed $reportType, mixed $locationLevel): array
    {
        if (!is_string($reportType) || !in_array($reportType, self::TYPES, true)) {
            throw ValidationException::withMessages(['reportType' => __('inspectra-ui.perf_invalid_report')]);
        }
        if (!is_string($locationLevel) || !in_array($locationLevel, self::LEVELS, true)) {
            throw ValidationException::withMessages(['locationLevel' => __('inspectra-ui.perf_invalid_level')]);
        }

        return ['report_type' => $reportType, 'location_level' => $locationLevel];
    }

    public function validate(mixed $from, mixed $to, mixed $area, mixed $reportType, mixed $locationLevel): array
    {
        return app(DashboardKpi::class)->validateFilters($from, $to, $area)
            + $this->selection($reportType, $locationLevel);
    }

    public static function includes(array $selection, string $section): bool
    {
        return $selection['report_type'] === 'all' || $selection['report_type'] === $section;
    }

    public function typeOptions(): array
    {
        return [
            'all' => __('inspectra-ui.perf_all_reports'),
            'executive' => __('inspectra-ui.perf_executive'),
            'inventory' => __('inspectra-ui.kpi_inventory'),
            'inspections' => __('inspectra-ui.kpi_inspections'),
            'findings' => __('inspectra-ui.ops_findings'),
            'work_orders' => __('inspectra-ui.ops_work_orders'),
            'location' => __('inspectra-ui.perf_location'),
            'pic' => __('inspectra-ui.perf_pic'),
        ];
    }

    public function levelOptions(): array
    {
        return [
            'site' => __('inspectra-ui.perf_site'),
            'building' => __('inspectra-ui.perf_building'),
            'floor' => __('inspectra-ui.perf_floor'),
            'area' => __('inspectra-ui.area'),
        ];
    }
}
