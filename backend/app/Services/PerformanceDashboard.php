<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Manager-only, read-only rollups. Fixed SQL; no externally supplied tenant,
 * SQL, membership, clock or sort. Aggregates reuse the alpha.2 cohorts.
 */
final class PerformanceDashboard
{
    private const LIMIT = 50;

    public function report(mixed $from, mixed $to, mixed $area = '', mixed $reportType = 'all', mixed $locationLevel = 'area'): array
    {
        $foundation = app(DashboardKpi::class);
        $tenant = $foundation->authorize();
        $actor = auth()->id();
        $selection = app(ReportFilters::class)->selection($reportType, $locationLevel);
        $base = app(OperationalDashboard::class)->report($from, $to, $area);
        abort_unless($foundation->authorize() === $tenant && auth()->id() === $actor, 403);

        $empty = ['rows' => [], 'truncated' => false];
        $showLocation = ReportFilters::includes($selection, 'location') || ReportFilters::includes($selection, 'executive');
        $location = $showLocation
            ? $this->location($tenant, $base['filters'], $base['as_of'], $selection['location_level'])
            : $empty;
        $pic = ReportFilters::includes($selection, 'pic')
            ? $this->pic($tenant, $base['filters'], $base['as_of'])
            : $empty;
        // Deterministic ordering already comes from the fixed location query.
        // Priority lists group counts, not a weighted score or safety judgment.
        $priority = array_slice(array_values(array_filter($location['rows'], static fn (array $row): bool =>
            $row['open_critical'] > 0 || $row['open_high'] > 0 || $row['sla_overdue'] > 0 || $row['task_overdue'] > 0
        )), 0, 5);
        abort_unless($foundation->authorize() === $tenant && auth()->id() === $actor, 403);

        return $base + [
            'selection' => $selection,
            'location' => $location,
            'pic' => $pic,
            'priority' => $priority,
        ];
    }

    // One group per current hierarchy key. Parent joins include tenant_id.
    // __GROUP_ID__ and __LABEL_FIELDS__ are replaced only with code constants.
    // Aggregate groups are joined AFTER grouping; no task x finding x WO fanout.
    private const LOCATION_SQL = <<<'SQL'
WITH location_scope AS (
    SELECT ar.id AS area_id, __GROUP_ID__ AS group_id, __LABEL_FIELDS__
    FROM areas ar
    INNER JOIN floors fl ON fl.tenant_id = ar.tenant_id AND fl.id = ar.floor_id
    INNER JOIN buildings bu ON bu.tenant_id = fl.tenant_id AND bu.id = fl.building_id
    INNER JOIN sites si ON si.tenant_id = bu.tenant_id AND si.id = bu.site_id
    WHERE ar.tenant_id = ? AND (? = '' OR ar.id = ?)
), location_labels AS (
    SELECT DISTINCT group_id, site_name, site_code, building_name, building_code,
        floor_name, floor_code, area_name, area_code
    FROM location_scope
), inventory_group AS (
    SELECT h.group_id, COUNT(*) AS assets_total, SUM(CASE WHEN a.is_active = 1 THEN 1 ELSE 0 END) AS assets_active
    FROM assets a
    INNER JOIN location_scope h ON h.area_id = a.area_id
    WHERE a.tenant_id = ?
    GROUP BY h.group_id
), task_group AS (
    SELECT h.group_id, __TASK_AGGREGATES__
    FROM (__TASK_COHORT__) AS cohort
    INNER JOIN location_scope h ON h.area_id = cohort.area_id
    GROUP BY h.group_id
), finding_group AS (
    SELECT h.group_id, __FINDING_AGGREGATES__
    FROM (__FINDING_COHORT__) AS cohort
    INNER JOIN location_scope h ON h.area_id = cohort.area_id
    GROUP BY h.group_id
), work_group AS (
    SELECT h.group_id, __WORK_AGGREGATES__
    FROM (__WORK_COHORT__) AS cohort
    INNER JOIN location_scope h ON h.area_id = cohort.area_id
    GROUP BY h.group_id
)
SELECT l.*, i.assets_total, i.assets_active,
    __TASK_FIELDS__,
    COALESCE(f.total, 0) AS findings_total, COALESCE(f.open_count, 0) AS findings_open,
    COALESCE(f.closed_count, 0) AS findings_closed,
    COALESCE(f.open_high, 0) AS open_high, COALESCE(f.open_critical, 0) AS open_critical,
    COALESCE(f.unknown_status, 0) AS finding_unknown_status,
    COALESCE(f.unknown_severity, 0) AS finding_unknown_severity,
    COALESCE(f.future_opened, 0) AS finding_future_opened,
    __WORK_FIELDS__
FROM location_labels l
INNER JOIN inventory_group i ON i.group_id = l.group_id
LEFT JOIN task_group t ON t.group_id = l.group_id
LEFT JOIN finding_group f ON f.group_id = l.group_id
LEFT JOIN work_group w ON w.group_id = l.group_id
ORDER BY open_critical DESC, open_high DESC, sla_overdue DESC, task_overdue DESC, l.group_id
LIMIT 51
SQL;

    // Active members of THIS tenant only. No email or inactive/foreign name.
    // Current assigned inspectors and current WO assignees are different roles
    // in the workflow. Combine on active member ID, never name. Unassigned and
    // unavailable assignments remain separate buckets, never dropped.
    private const PIC_SQL = <<<'SQL'
WITH active_members AS (
    SELECT m.user_id, u.name
    FROM tenant_memberships m
    INNER JOIN users u ON u.id = m.user_id
    WHERE m.tenant_id = ? AND m.status = 'active'
), task_group AS (
    SELECT CASE WHEN cohort.task_pic IS NULL THEN 'unassigned'
        WHEN m.user_id IS NULL THEN 'unavailable' ELSE CAST(m.user_id AS CHAR) END AS group_id,
        __TASK_AGGREGATES__
    FROM (__TASK_COHORT__) AS cohort
    LEFT JOIN active_members m ON m.user_id = cohort.task_pic
    GROUP BY group_id
), work_group AS (
    SELECT CASE WHEN cohort.work_pic IS NULL THEN 'unassigned'
        WHEN m.user_id IS NULL THEN 'unavailable' ELSE CAST(m.user_id AS CHAR) END AS group_id,
        __WORK_AGGREGATES__
    FROM (__WORK_COHORT__) AS cohort
    LEFT JOIN active_members m ON m.user_id = cohort.work_pic
    GROUP BY group_id
), pic_keys AS (
    SELECT group_id FROM task_group
    UNION
    SELECT group_id FROM work_group
)
SELECT k.group_id, m.name AS pic_name, __TASK_FIELDS__, __WORK_FIELDS__
FROM pic_keys k
LEFT JOIN active_members m ON CAST(m.user_id AS CHAR) = k.group_id
LEFT JOIN task_group t ON t.group_id = k.group_id
LEFT JOIN work_group w ON w.group_id = k.group_id
ORDER BY CASE WHEN k.group_id IN ('unassigned', 'unavailable') THEN 0 ELSE 1 END,
    sla_overdue DESC, task_overdue DESC, task_open DESC, wo_outstanding DESC, k.group_id
LIMIT 51
SQL;

    private const TASK_FIELDS = <<<'SQL'
COALESCE(t.total, 0) AS task_total, COALESCE(t.due, 0) AS task_due,
    COALESCE(t.cancelled, 0) AS task_cancelled, COALESCE(t.pending, 0) AS task_pending,
    COALESCE(t.in_progress, 0) AS task_in_progress, COALESCE(t.submitted, 0) AS task_submitted,
    COALESCE(t.pending, 0) + COALESCE(t.in_progress, 0) + COALESCE(t.submitted, 0) AS task_open,
    COALESCE(t.on_time, 0) AS task_on_time, COALESCE(t.late, 0) AS task_late,
    COALESCE(t.overdue, 0) AS task_overdue, COALESCE(t.future_due, 0) AS task_future_due,
    COALESCE(t.completion_unknown, 0) AS task_completion_unknown,
    COALESCE(t.unknown_status, 0) AS task_unknown_status
SQL;

    // Item counts are additive across areas/PICs; distinct WO headers are NOT
    // additive across areas. Therefore never expose header counts in rollups.
    private const WORK_FIELDS = <<<'SQL'
COALESCE(w.items, 0) AS wo_items, COALESCE(w.outstanding, 0) AS wo_outstanding,
    COALESCE(w.verified_count, 0) AS wo_verified, COALESCE(w.verification_unknown, 0) AS wo_verification_unknown,
    COALESCE(w.unknown_status, 0) AS wo_unknown_status, COALESCE(w.sla_eligible, 0) AS sla_eligible,
    COALESCE(w.sla_on_time, 0) AS sla_on_time, COALESCE(w.sla_overdue, 0) AS sla_overdue,
    COALESCE(w.sla_unknown, 0) AS sla_unknown, COALESCE(w.unconfigured, 0) AS sla_unconfigured
SQL;

    private function sqlParts(): array
    {
        return [
            '__TASK_AGGREGATES__' => DashboardKpi::TASK_AGGREGATES,
            '__TASK_COHORT__' => DashboardKpi::taskCohortSql(),
            '__FINDING_AGGREGATES__' => OperationalDashboard::FINDING_AGGREGATES,
            '__FINDING_COHORT__' => OperationalDashboard::findingCohortSql(),
            '__WORK_AGGREGATES__' => OperationalDashboard::WORK_ORDER_AGGREGATES,
            '__WORK_COHORT__' => OperationalDashboard::workOrderCohortSql(),
            '__TASK_FIELDS__' => self::TASK_FIELDS,
            '__WORK_FIELDS__' => self::WORK_FIELDS,
        ];
    }

    private function taskBindings(string $tenant, array $filters, string $asOf): array
    {
        return [$asOf, $asOf, $tenant, $filters['start'], $filters['end_exclusive'], $filters['area'], $filters['area']];
    }

    private function location(string $tenant, array $filters, string $asOf, string $level): array
    {
        // Level comes from strict ReportFilters allowlist. Each SQL identifier
        // below is source-owned. No free-form GROUP BY or column string.
        $aliases = ['site' => 'si', 'building' => 'bu', 'floor' => 'fl', 'area' => 'ar'];
        $groupAlias = match ($level) {
            'site' => 'si', 'building' => 'bu', 'floor' => 'fl', 'area' => 'ar',
        };
        $labels = [];
        $include = true;
        foreach ($aliases as $key => $alias) {
            $labels[] = ($include ? $alias.'.name' : 'NULL').' AS '.$key.'_name';
            $labels[] = ($include ? $alias.'.code' : 'NULL').' AS '.$key.'_code';
            if ($key === $level) {
                $include = false;
            }
        }
        $sql = strtr(self::LOCATION_SQL, $this->sqlParts() + [
            '__GROUP_ID__' => $groupAlias.'.id',
            '__LABEL_FIELDS__' => implode(', ', $labels),
        ]);
        $rows = DB::select($sql, array_merge(
            [$tenant, $filters['area'], $filters['area'], $tenant],
            $this->taskBindings($tenant, $filters, $asOf),
            OperationalDashboard::findingBindings($tenant, $filters, $asOf),
            OperationalDashboard::workOrderBindings($tenant, $filters, $asOf)
        ));
        $result = [];
        foreach (array_slice($rows, 0, self::LIMIT) as $row) {
            $path = [];
            foreach (array_keys($aliases) as $key) {
                $name = $row->{$key.'_name'};
                if ($name !== null) {
                    $path[] = $name.' ('.$row->{$key.'_code'}.')';
                }
                unset($row->{$key.'_name'}, $row->{$key.'_code'});
            }
            $id = $row->group_id;
            unset($row->group_id);
            $result[] = ['id' => $id, 'label' => implode(' / ', $path)] + $this->metrics($row);
        }

        return ['rows' => $result, 'truncated' => count($rows) > self::LIMIT];
    }

    private function pic(string $tenant, array $filters, string $asOf): array
    {
        $rows = DB::select(strtr(self::PIC_SQL, $this->sqlParts()), array_merge(
            [$tenant],
            $this->taskBindings($tenant, $filters, $asOf),
            OperationalDashboard::workOrderBindings($tenant, $filters, $asOf)
        ));
        $result = [];
        foreach (array_slice($rows, 0, self::LIMIT) as $row) {
            $kind = match ($row->group_id) {
                'unassigned' => 'unassigned',
                'unavailable' => 'unavailable',
                default => 'member',
            };
            $label = $row->pic_name;
            $id = $kind === 'member' ? (string) $row->group_id : $kind;
            unset($row->group_id, $row->pic_name);
            $result[] = ['id' => $id, 'kind' => $kind, 'label' => $label] + $this->metrics($row);
        }

        return ['rows' => $result, 'truncated' => count($rows) > self::LIMIT];
    }

    private function metrics(object $row): array
    {
        $counts = array_map(static fn ($value) => (int) $value, (array) $row);
        $counts['task_approved'] = $counts['task_on_time'] + $counts['task_late'];
        $counts['task_rate'] = $counts['task_due'] > 0 && !$counts['task_completion_unknown'] && !$counts['task_unknown_status']
            ? round(100 * $counts['task_on_time'] / $counts['task_due'], 1) : null;
        $counts['sla_rate'] = $counts['sla_eligible'] > 0 && !$counts['sla_unknown']
            ? round(100 * $counts['sla_on_time'] / $counts['sla_eligible'], 1) : null;

        // Report anomaly indicators without treating the rate as zero.
        $counts['anomaly'] = (bool) ($counts['task_completion_unknown'] || $counts['task_unknown_status']
            || $counts['wo_verification_unknown'] || $counts['wo_unknown_status'] || $counts['sla_unknown']
            || ($counts['finding_unknown_status'] ?? 0) || ($counts['finding_unknown_severity'] ?? 0)
            || ($counts['finding_future_opened'] ?? 0));

        return $counts;
    }
}
