<?php

namespace App\Services;

use App\Tenancy\TenantContext;
use App\Tenancy\TenantPermissions;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Read-only operational KPIs. No tenant ID, clock or SQL supplied by the caller.
 * All dates are UTC; inventory is current, tasks are a due-date cohort.
 */
final class DashboardKpi
{
    private const AREA_LIMIT = 200;

    /** Shared fixed, code-owned SQL. No public input can modify these fragments. */
    public const TASK_AGGREGATES = <<<'SQL'
COUNT(*) AS total,
SUM(CASE WHEN status <> 'cancelled' THEN 1 ELSE 0 END) AS due,
SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress,
SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) AS submitted,
SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_status,
SUM(CASE WHEN status <> 'cancelled' AND due_at > as_of THEN 1 ELSE 0 END) AS future_due,
SUM(CASE WHEN status IN ('pending', 'in_progress', 'submitted') AND due_at < as_of THEN 1 ELSE 0 END) AS overdue,
SUM(CASE WHEN approved_at IS NOT NULL AND approved_at <= due_at THEN 1 ELSE 0 END) AS on_time,
SUM(CASE WHEN approved_at IS NOT NULL AND approved_at > due_at THEN 1 ELSE 0 END) AS late,
SUM(CASE WHEN status = 'completed' AND approved_at IS NULL THEN 1 ELSE 0 END) AS completion_unknown,
SUM(CASE WHEN status NOT IN ('pending', 'in_progress', 'submitted', 'completed', 'cancelled') THEN 1 ELSE 0 END) AS unknown_status
SQL;

    public const APPROVAL_JOINS = <<<'SQL'
LEFT JOIN inspection_executions e
    ON e.tenant_id = t.tenant_id AND e.task_id = t.id
    AND e.version_id = t.version_id
    AND t.status = 'completed' AND e.status = 'completed'
LEFT JOIN inspection_submissions s
    ON s.tenant_id = e.tenant_id AND s.execution_id = e.id
    AND s.inspector_id = e.inspector_id
    AND NOT EXISTS (
        SELECT 1 FROM inspection_submissions newer
        WHERE newer.tenant_id = s.tenant_id
            AND newer.execution_id = s.execution_id
            AND newer.revision > s.revision
    )
LEFT JOIN inspection_reviews r
    ON r.tenant_id = s.tenant_id AND r.submission_id = s.id
    AND r.decision = 'approve'
    AND r.reviewer_id <> s.inspector_id
    AND r.reviewed_at >= s.submitted_at AND r.reviewed_at <= ?
SQL;

    private const TASK_COHORT_START = <<<'SQL'
SELECT t.status, t.due_at, r.reviewed_at AS approved_at, ? AS as_of,
    a.area_id AS area_id, t.assigned_user_id AS task_pic
FROM inspection_tasks t
INNER JOIN assets a
    ON a.tenant_id = t.tenant_id AND a.id = t.asset_id
SQL;

    private const TASK_COHORT_END = <<<'SQL'
WHERE t.tenant_id = ?
    AND t.due_at >= ? AND t.due_at < ?
    AND (? = '' OR a.area_id = ?)
SQL;

    public static function taskCohortSql(): string
    {
        return self::TASK_COHORT_START."\n".self::APPROVAL_JOINS."\n".self::TASK_COHORT_END;
    }

    public static function taskCounts(object $row): array
    {
        $counts = array_map(static fn ($value) => (int) $value, (array) $row);
        $counts['approved_completed'] = $counts['on_time'] + $counts['late'];
        $counts['on_time_rate'] = $counts['due'] > 0 && !$counts['completion_unknown'] && !$counts['unknown_status']
            ? round(100 * $counts['on_time'] / $counts['due'], 1)
            : null;

        return $counts;
    }


    public function canView(): bool
    {
        return app(TenantPermissions::class)->roleAllows('inspections.verify') && (config('inspectra-commercial.enforce') === false
                || app(\App\Services\Saas\CommercialGate::class)->allows('dashboard.advanced', 'read'));
    }

    public function authorize(): string
    {
        // Central commercial entitlement seam for v0.10.0.
        if (!$this->canView()) {
            throw new AuthorizationException('Permission denied.');
        }

        return app(TenantContext::class)->id();
    }

    public function validateFilters(mixed $from, mixed $to, mixed $area = ''): array
    {
        return $this->filters($this->authorize(), $from, $to, $area);
    }

    private function date(mixed $value, string $field): DateTimeImmutable
    {
        // Reject relative dates, timezones, invalid days and out-of-range years.
        if (!is_string($value) || !preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $m)
            || (int) $m[1] > 9998 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw ValidationException::withMessages([$field => __('inspectra-ui.kpi_invalid_date')]);
        }

        return new DateTimeImmutable($value, new DateTimeZone('UTC'));
    }

    private function area(string $tenant, mixed $area): string
    {
        if ($area === '' || $area === null) {
            return '';
        }

        if (!is_string($area) || !preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $area)) {
            throw ValidationException::withMessages(['area' => __('inspectra-ui.kpi_invalid_area')]);
        }

        $canonical = DB::table('areas')->where('tenant_id', $tenant)->where('id', $area)->value('id');
        abort_unless(is_string($canonical), 404);

        return $canonical;
    }

    private function filters(string $tenant, mixed $from, mixed $to, mixed $area): array
    {
        $start = $this->date($from, 'from');
        $end = $this->date($to, 'to');

        if ($end < $start || $start->diff($end)->days > 365) {
            throw ValidationException::withMessages(['to' => __('inspectra-ui.kpi_invalid_range')]);
        }

        return [
            'from' => $start->format('Y-m-d'),
            'to' => $end->format('Y-m-d'),
            'start' => $start->format('Y-m-d H:i:s'),
            'end_exclusive' => $end->modify('+1 day')->format('Y-m-d H:i:s'),
            'area' => $this->area($tenant, $area),
        ];
    }

    /**
     * Bounded, tenant-scoped area choices. An applied area stays available even
     * when the user searches for a different name or code.
     */
    public function areaOptions(mixed $search = '', mixed $selected = ''): array
    {
        $tenant = $this->authorize();

        if (!is_string($search) || mb_strlen($search) > 100) {
            throw ValidationException::withMessages(['areaSearch' => __('inspectra-ui.kpi_invalid_search')]);
        }

        $search = trim($search);
        $selected = $this->area($tenant, $selected);
        // Include the hierarchy in labels because area codes/names can repeat
        // under different floors. Every parent join remains tenant-qualified.
        $query = DB::table('areas as ar')
            ->join('floors as fl', fn ($join) => $join->on('fl.tenant_id', '=', 'ar.tenant_id')->on('fl.id', '=', 'ar.floor_id'))
            ->join('buildings as bu', fn ($join) => $join->on('bu.tenant_id', '=', 'fl.tenant_id')->on('bu.id', '=', 'fl.building_id'))
            ->join('sites as si', fn ($join) => $join->on('si.tenant_id', '=', 'bu.tenant_id')->on('si.id', '=', 'bu.site_id'))
            ->where('ar.tenant_id', $tenant)
            ->select(['ar.id', 'ar.name', 'ar.code', 'fl.name as floor_name', 'bu.name as building_name', 'si.name as site_name']);
        $label = static fn ($row) => $row->site_name.' / '.$row->building_name.' / '.$row->floor_name.' / '.$row->name.' ('.$row->code.')';

        $rows = (clone $query)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('ar.name', 'like', '%'.$search.'%')
                ->orWhere('ar.code', 'like', '%'.$search.'%')))
            ->orderBy('ar.name')->orderBy('ar.code')->orderBy('ar.id')
            ->limit(self::AREA_LIMIT + 1)
            ->get();

        $truncated = $rows->count() > self::AREA_LIMIT;
        $options = $rows->take(self::AREA_LIMIT)->mapWithKeys(
            fn ($row) => [$row->id => $label($row)]
        )->all();

        if ($selected !== '' && !array_key_exists($selected, $options)) {
            $row = (clone $query)->where('ar.id', $selected)->first();
            abort_unless($row, 404);
            $options[$row->id] = $label($row);
        }

        abort_unless($this->authorize() === $tenant, 403);

        return ['options' => $options, 'truncated' => $truncated];
    }

    public function report(mixed $from, mixed $to, mixed $area = ''): array
    {
        $tenant = $this->authorize();
        $filters = $this->filters($tenant, $from, $to, $area);
        $asOf = now('UTC')->format('Y-m-d H:i:s');

        $inventory = DB::table('assets')
            ->where('tenant_id', $tenant)
            ->when($filters['area'] !== '', fn ($q) => $q->where('area_id', $filters['area']))
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active')
            ->first();

        // At most one latest revision and one review per task by existing unique
        // constraints. Every tenant-owned join additionally matches tenant_id.
        // No evidence/answer manifests, user names, or detail rows are selected.
        // Raw SQL is fixed and all caller-derived values are bound parameters.
        $tasks = DB::selectOne(
            'SELECT '.self::TASK_AGGREGATES.' FROM ('.self::taskCohortSql().') AS cohort', [
                $asOf, $asOf, $tenant, $filters['start'],
                $filters['end_exclusive'], $filters['area'], $filters['area'],
            ]);

        $counts = self::taskCounts($tasks);

        // Fresh authorization before returning any data, including after a query.
        abort_unless($this->authorize() === $tenant, 403);

        return [
            'filters' => $filters,
            'as_of' => $asOf,
            'inventory' => [
                'total' => (int) $inventory->total,
                'active' => (int) $inventory->active,
                'inactive' => (int) $inventory->total - (int) $inventory->active,
            ],
            'tasks' => $counts,
        ];
    }
}
