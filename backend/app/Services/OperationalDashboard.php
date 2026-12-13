<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * Read-only operational dashboard. Reuses the approved alpha.1 filter,
 * permission, clock and task cohort; never loads evidence or changes statuses.
 */
final class OperationalDashboard
{
    // Same tenant-qualified source path as CorrectiveFindingRegistry. Manager
    // inspections.verify already implies schedules.manage (all tenant tasks).
    // Aggregate directly to avoid materializing FindingAnalytics detail rows.
    private const FINDING_SOURCE = <<<'SQL'
FROM corrective_findings c
INNER JOIN inspection_findings f
    ON f.tenant_id = c.tenant_id AND f.submission_id = c.submission_id AND f.question_id = c.question_id
INNER JOIN inspection_submissions s
    ON s.tenant_id = f.tenant_id AND s.id = f.submission_id
INNER JOIN inspection_executions e
    ON e.tenant_id = s.tenant_id AND e.id = s.execution_id
INNER JOIN inspection_tasks t
    ON t.tenant_id = e.tenant_id AND t.id = e.task_id
INNER JOIN assets a
    ON a.tenant_id = t.tenant_id AND a.id = t.asset_id
INNER JOIN areas ar
    ON ar.tenant_id = a.tenant_id AND ar.id = a.area_id
SQL;

    public function report(mixed $from, mixed $to, mixed $area = ''): array
    {
        $foundation = app(DashboardKpi::class);
        $tenant = $foundation->authorize();
        $actor = auth()->id();
        $base = $foundation->report($from, $to, $area);
        abort_unless($foundation->authorize() === $tenant && auth()->id() === $actor, 403);

        $filters = $base['filters'];
        $asOf = $base['as_of'];
        // The caller cannot supply any tenant ID, as-of clock, or SQL fragment.
        $result = $base + [
            'readiness' => $this->readiness($tenant, $filters['area'], $asOf),
            'asset_types' => $this->assetTypes($tenant, $filters['area']),
            'trend' => $this->trend($tenant, $filters, $asOf, $base['tasks']),
            'findings' => $this->findings($tenant, $filters, $asOf),
            'work_orders' => $this->workOrders($tenant, $filters, $asOf),
        ];
        abort_unless($foundation->authorize() === $tenant && auth()->id() === $actor, 403);

        return $result;
    }

    private function counts(object $row): array
    {
        return array_map(static fn ($value) => (int) $value, (array) $row);
    }

    private function rate(int $numerator, int $denominator, bool $unknown = false): ?float
    {
        return $denominator > 0 && !$unknown ? round(100 * $numerator / $denominator, 1) : null;
    }

    private function trend(string $tenant, array $filters, string $asOf, array $total): array
    {
        // Both alpha.1 totals and these monthly rows use identical task SQL,
        // approval predicates, statuses and percentage formula.
        $rows = DB::select(
            'SELECT SUBSTR(due_at, 1, 7) AS month_key, '.DashboardKpi::TASK_AGGREGATES
            .' FROM ('.DashboardKpi::taskCohortSql().') AS cohort'
            .' GROUP BY SUBSTR(due_at, 1, 7) ORDER BY month_key',
            [$asOf, $asOf, $tenant, $filters['start'], $filters['end_exclusive'], $filters['area'], $filters['area']]
        );
        $byMonth = [];
        foreach ($rows as $row) {
            $month = $row->month_key;
            unset($row->month_key);
            $byMonth[$month] = DashboardKpi::taskCounts($row);
        }

        // At most 13 UTC month buckets for a validated 366 calendar-day range.
        $utc = new DateTimeZone('UTC');
        $first = (new DateTimeImmutable($filters['from'], $utc))->modify('first day of this month');
        $end = new DateTimeImmutable($filters['to'], $utc);
        $empty = array_fill_keys(array_keys($total), 0);
        $empty['on_time_rate'] = null;
        $result = [];
        for ($month = $first; $month <= $end; $month = $month->modify('+1 month')) {
            $key = $month->format('Y-m');
            $result[] = ['month' => $key] + ($byMonth[$key] ?? $empty);
        }

        return $result;
    }

    private const READINESS_SELECT = <<<'SQL'
SELECT COUNT(*) AS active_assets,
    SUM(CASE WHEN ap.latest_approved_at IS NULL THEN 1 ELSE 0 END) AS unassessed,
    SUM(CASE WHEN ap.latest_approved_at IS NOT NULL AND COALESCE(risk.open_count, 0) = 0 AND COALESCE(risk.unknown_count, 0) = 0 THEN 1 ELSE 0 END) AS assessed_no_open,
    SUM(CASE WHEN ap.latest_approved_at IS NOT NULL AND COALESCE(risk.open_count, 0) > 0 AND COALESCE(risk.unknown_count, 0) = 0 THEN 1 ELSE 0 END) AS assessed_open,
    SUM(CASE WHEN ap.latest_approved_at IS NOT NULL AND COALESCE(risk.unknown_count, 0) > 0 THEN 1 ELSE 0 END) AS assessed_unknown_findings,
    SUM(CASE WHEN COALESCE(risk.open_count, 0) > 0 THEN 1 ELSE 0 END) AS with_open_findings,
    SUM(CASE WHEN COALESCE(risk.high_critical_count, 0) > 0 THEN 1 ELSE 0 END) AS with_high_critical,
    SUM(CASE WHEN COALESCE(risk.unknown_count, 0) > 0 THEN 1 ELSE 0 END) AS unknown_finding_assets
FROM assets base
LEFT JOIN (
    SELECT t.tenant_id, t.asset_id, MAX(r.reviewed_at) AS latest_approved_at
    FROM inspection_tasks t
SQL;

    private const READINESS_APPROVAL_TAIL = <<<'SQL'
    WHERE t.tenant_id = ? AND r.reviewed_at IS NOT NULL
    GROUP BY t.tenant_id, t.asset_id
) ap ON ap.tenant_id = base.tenant_id AND ap.asset_id = base.id
LEFT JOIN (
    SELECT c.tenant_id, a.id AS asset_id,
        SUM(CASE WHEN c.status = 'open' THEN 1 ELSE 0 END) AS open_count,
        SUM(CASE WHEN c.status = 'open' AND c.severity IN ('high', 'critical') THEN 1 ELSE 0 END) AS high_critical_count,
        SUM(CASE WHEN c.status NOT IN ('open', 'closed') THEN 1 ELSE 0 END) AS unknown_count
SQL;

    private const READINESS_RISK_TAIL = <<<'SQL'
    WHERE c.tenant_id = ?
    GROUP BY c.tenant_id, a.id
) risk ON risk.tenant_id = base.tenant_id AND risk.asset_id = base.id
WHERE base.tenant_id = ? AND base.is_active = 1
    AND (? = '' OR base.area_id = ?)
SQL;

    private function readiness(string $tenant, string $area, string $asOf): array
    {
        // Historical approved inspection evidence and current corrective findings
        // apply to current active inventory. No date filter and no score-based
        // physical safety inference. Latest approval timestamp, not submission.
        $sql = self::READINESS_SELECT."\n".DashboardKpi::APPROVAL_JOINS."\n"
            .self::READINESS_APPROVAL_TAIL."\n".self::FINDING_SOURCE."\n".self::READINESS_RISK_TAIL;
        $counts = $this->counts(DB::selectOne($sql, [$asOf, $tenant, $tenant, $tenant, $area, $area]));
        $counts['assessed'] = $counts['active_assets'] - $counts['unassessed'];
        $counts['assessment_coverage'] = $this->rate($counts['assessed'], $counts['active_assets']);

        return $counts;
    }

    private const TYPE_SQL = <<<'SQL'
SELECT ac.name AS category_name, aty.name AS type_name, ac.id AS category_id, aty.id AS type_id,
    COUNT(*) AS total, SUM(CASE WHEN a.is_active = 1 THEN 1 ELSE 0 END) AS active_count
FROM assets a
INNER JOIN asset_types aty ON aty.tenant_id = a.tenant_id AND aty.id = a.asset_type_id
INNER JOIN asset_categories ac ON ac.tenant_id = aty.tenant_id AND ac.id = aty.asset_category_id
WHERE a.tenant_id = ? AND (? = '' OR a.area_id = ?)
GROUP BY ac.id, ac.name, aty.id, aty.name
ORDER BY active_count DESC, category_name, type_name, category_id, type_id
LIMIT 51
SQL;

    private function assetTypes(string $tenant, string $area): array
    {
        $rows = DB::select(self::TYPE_SQL, [$tenant, $area, $area]);
        $truncated = count($rows) > 50;
        $result = [];
        foreach (array_slice($rows, 0, 50) as $row) {
            $result[] = [
                'category' => $row->category_name, 'type' => $row->type_name,
                'total' => (int) $row->total, 'active' => (int) $row->active_count,
                'inactive' => (int) $row->total - (int) $row->active_count,
            ];
        }

        return ['rows' => $result, 'truncated' => $truncated];
    }

    public const FINDING_AGGREGATES = <<<'SQL'
COUNT(*) AS total,
    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_count,
    SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_count,
    SUM(CASE WHEN status NOT IN ('open', 'closed') THEN 1 ELSE 0 END) AS unknown_status,
    SUM(CASE WHEN severity = 'unclassified' THEN 1 ELSE 0 END) AS unclassified,
    SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) AS low_count,
    SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) AS medium_count,
    SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) AS high_count,
    SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) AS critical_count,
    SUM(CASE WHEN severity NOT IN ('unclassified','low','medium','high','critical') THEN 1 ELSE 0 END) AS unknown_severity,
    SUM(CASE WHEN status = 'open' AND severity = 'high' THEN 1 ELSE 0 END) AS open_high,
    SUM(CASE WHEN status = 'open' AND severity = 'critical' THEN 1 ELSE 0 END) AS open_critical,
    SUM(CASE WHEN status = 'open' AND opened_at <= as_of AND opened_at > day8 THEN 1 ELSE 0 END) AS age_0_7,
    SUM(CASE WHEN status = 'open' AND opened_at <= day8 AND opened_at > day31 THEN 1 ELSE 0 END) AS age_8_30,
    SUM(CASE WHEN status = 'open' AND opened_at <= day31 AND opened_at > day91 THEN 1 ELSE 0 END) AS age_31_90,
    SUM(CASE WHEN status = 'open' AND opened_at <= day91 THEN 1 ELSE 0 END) AS age_91_plus,
    SUM(CASE WHEN opened_at > as_of THEN 1 ELSE 0 END) AS future_opened
SQL;

    private const FINDINGS_START = <<<'SQL'
SELECT c.status, c.severity, c.opened_at, ? AS as_of, ? AS day8, ? AS day31, ? AS day91,
    a.area_id AS area_id
SQL;

    private const FINDINGS_TAIL = <<<'SQL'
    WHERE c.tenant_id = ? AND c.opened_at >= ? AND c.opened_at < ?
        AND (? = '' OR a.area_id = ?)
SQL;

    public static function findingCohortSql(): string
    {
        return self::FINDINGS_START."\n".self::FINDING_SOURCE."\n".self::FINDINGS_TAIL;
    }

    public static function findingBindings(string $tenant, array $filters, string $asOf): array
    {
        $now = new DateTimeImmutable($asOf, new DateTimeZone('UTC'));

        return [
            $asOf, $now->modify('-8 days')->format('Y-m-d H:i:s'),
            $now->modify('-31 days')->format('Y-m-d H:i:s'), $now->modify('-91 days')->format('Y-m-d H:i:s'),
            $tenant, $filters['start'], $filters['end_exclusive'], $filters['area'], $filters['area'],
        ];
    }

    private function findings(string $tenant, array $filters, string $asOf): array
    {
        $counts = $this->counts(DB::selectOne(
            'SELECT '.self::FINDING_AGGREGATES.' FROM ('.self::findingCohortSql().') AS cohort',
            self::findingBindings($tenant, $filters, $asOf)
        ));
        $counts['closure_rate'] = $this->rate($counts['closed_count'], $counts['total'], (bool) $counts['unknown_status'] || (bool) $counts['future_opened']);

        return $counts;
    }

    public const WORK_ORDER_AGGREGATES = <<<'SQL'
COUNT(*) AS items,
    COUNT(DISTINCT order_id) AS orders_count,
    SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) AS assigned_count,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_count,
    SUM(CASE WHEN status = 'remediated' THEN 1 ELSE 0 END) AS awaiting_verification,
    SUM(CASE WHEN status IN ('assigned','in_progress','remediated') THEN 1 ELSE 0 END) AS outstanding,
    SUM(CASE WHEN status IN ('remediated','verified') AND valid_remediation = 1 THEN 1 ELSE 0 END) AS remediated_count,
    SUM(CASE WHEN status = 'verified' AND finding_status = 'closed' AND valid_remediation = 1 AND verified_review IS NOT NULL THEN 1 ELSE 0 END) AS verified_count,
    SUM(CASE WHEN status = 'verified' AND (finding_status <> 'closed' OR valid_remediation = 0 OR verified_review IS NULL) THEN 1 ELSE 0 END) AS verification_unknown,
    SUM(CASE WHEN status NOT IN ('assigned','in_progress','remediated','verified') THEN 1 ELSE 0 END) AS unknown_status,
    SUM(CASE WHEN attempt > 1 THEN 1 ELSE 0 END) AS rework_items,
    SUM(CASE WHEN has_extension = 1 THEN 1 ELSE 0 END) AS extended_items,
    SUM(CASE WHEN due_at IS NULL THEN 1 ELSE 0 END) AS unconfigured,
    SUM(CASE WHEN due_at IS NOT NULL AND timing_unknown = 1 THEN 1 ELSE 0 END) AS sla_unknown,
    SUM(CASE WHEN due_at IS NOT NULL AND valid_remediation = 1 AND timing_unknown = 0 THEN 1 ELSE 0 END) AS sla_eligible,
    SUM(CASE WHEN due_at IS NOT NULL AND valid_remediation = 1 AND timing_unknown = 0 AND remediated_at <= due_at AND sla_breached_at IS NULL THEN 1 ELSE 0 END) AS sla_on_time,
    SUM(CASE WHEN status IN ('assigned','in_progress') AND remediated_at IS NULL AND due_at < as_of AND timing_unknown = 0 THEN 1 ELSE 0 END) AS sla_overdue,
    SUM(CASE WHEN sla_breached_at IS NOT NULL AND sla_breached_at <= as_of THEN 1 ELSE 0 END) AS recorded_breach,
    SUM(CASE WHEN valid_remediation = 1 AND original_due_at IS NOT NULL AND remediated_at > original_due_at THEN 1 ELSE 0 END) AS after_original_deadline
SQL;

    private const WORK_ORDER_START = <<<'SQL'
SELECT rows_in_scope.*,
        CASE WHEN status IN ('remediated','verified') AND remediated_at IS NOT NULL
            AND remediated_at >= order_created_at AND remediated_at <= as_of THEN 1 ELSE 0 END AS valid_remediation,
        CASE WHEN status NOT IN ('assigned','in_progress','remediated','verified')
            OR order_created_at > as_of
            OR (status IN ('remediated','verified') AND (remediated_at IS NULL OR remediated_at < order_created_at OR remediated_at > as_of))
            OR (status IN ('assigned','in_progress') AND remediated_at IS NOT NULL)
            OR (sla_breached_at IS NOT NULL AND sla_breached_at > as_of)
            THEN 1 ELSE 0 END AS timing_unknown
    FROM (
        SELECT o.id AS order_id, o.created_at AS order_created_at, w.status,
            c.status AS finding_status, w.due_at, w.original_due_at, w.remediated_at,
            w.sla_breached_at, w.attempt, wr.id AS verified_review, ? AS as_of,
            a.area_id AS area_id, o.assigned_user_id AS work_pic,
            CASE WHEN EXISTS (
                SELECT 1 FROM work_order_sla_extensions ex
                WHERE ex.tenant_id = w.tenant_id AND ex.work_order_id = w.work_order_id
                    AND ex.item_id = w.id AND ex.created_at <= ?
            ) THEN 1 ELSE 0 END AS has_extension
SQL;

    private const WORK_ORDER_TAIL = <<<'SQL'
INNER JOIN work_order_items w ON w.tenant_id = c.tenant_id AND w.finding_id = c.id
INNER JOIN work_orders o ON o.tenant_id = w.tenant_id AND o.id = w.work_order_id
LEFT JOIN work_order_reviews wr ON wr.tenant_id = w.tenant_id AND wr.work_order_id = w.work_order_id
    AND wr.item_id = w.id AND wr.attempt = w.attempt AND wr.decision = 'verify'
    AND wr.reviewer_id <> o.assigned_user_id AND wr.created_at >= w.remediated_at AND wr.created_at <= ?
WHERE c.tenant_id = ? AND o.created_at >= ? AND o.created_at < ?
    AND (? = '' OR a.area_id = ?)
    ) AS rows_in_scope
SQL;

    public static function workOrderCohortSql(): string
    {
        return self::WORK_ORDER_START."\n".self::FINDING_SOURCE."\n".self::WORK_ORDER_TAIL;
    }

    public static function workOrderBindings(string $tenant, array $filters, string $asOf): array
    {
        return [$asOf, $asOf, $asOf, $tenant, $filters['start'], $filters['end_exclusive'], $filters['area'], $filters['area']];
    }

    private function workOrders(string $tenant, array $filters, string $asOf): array
    {
        // WorkOrderSla::state uses current due_at and remediated_at. Following
        // FindingAnalytics, recorded breach remains late even after extension.
        // We aggregate the same semantics in SQL, without N+1 item loading.
        // One review per item/attempt, one item per finding; never join events.
        $counts = $this->counts(DB::selectOne(
            'SELECT '.self::WORK_ORDER_AGGREGATES.' FROM ('.self::workOrderCohortSql().') AS cohort',
            self::workOrderBindings($tenant, $filters, $asOf)
        ));
        $counts['sla_late'] = $counts['sla_eligible'] - $counts['sla_on_time'];
        $counts['sla_rate'] = $this->rate($counts['sla_on_time'], $counts['sla_eligible'], (bool) $counts['sla_unknown']);

        return $counts;
    }
}
