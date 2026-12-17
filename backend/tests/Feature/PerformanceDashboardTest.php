<?php

namespace Tests\Feature;

use App\Filament\Tenant\Pages\KpiDashboard;
use App\Models\TenantMembership;
use App\Services\DashboardKpi;
use App\Services\OperationalDashboard;
use App\Services\PerformanceDashboard;
use App\Services\ReportFilters;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class PerformanceDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['inspectra-workflow.legacy_test'=>true]);

        // Fail closed before any migrations. Never touch inspectra_dev.
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || !empty(config('database.connections.sqlite.url'))
            || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Unsafe testing database.');
        }

        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new \RuntimeException(Artisan::output());
        }

        $this->travelTo(Carbon::parse('2026-12-13 12:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function activate(string $role = 'owner', ?string $tenant = null): TenantMembership
    {
        $data = ['role' => $role];
        if ($tenant !== null) {
            $data['tenant_id'] = $tenant;
        }
        $m = TenantMembership::factory()->create($data);
        $this->actingAs($m->user);
        app(TenantContext::class)->activate($m->user, $m->tenant_id);

        return $m;
    }

    private function service(): PerformanceDashboard
    {
        return app(PerformanceDashboard::class);
    }

    private function insert(string $table, array $values): string
    {
        $id = (string) Str::ulid();
        DB::table($table)->insert(['id' => $id] + $values);

        return $id;
    }

    /** Controlled relational fixtures; no application lifecycle bypass at runtime. */
    private function fixture(): array
    {
        $owner = $this->activate();
        $tenant = $owner->tenant_id;
        $inspector = TenantMembership::factory()->create(['tenant_id' => $tenant, 'role' => 'inspector']);
        $base = ['tenant_id' => $tenant];
        $site = $this->insert('sites', $base + ['code' => 'S', 'name' => 'Site']);
        $building = $this->insert('buildings', $base + ['site_id' => $site, 'code' => 'B', 'name' => 'Building']);
        $floor = $this->insert('floors', $base + ['building_id' => $building, 'code' => 'F', 'name' => 'Floor']);
        $area = $this->insert('areas', $base + ['floor_id' => $floor, 'code' => 'A', 'name' => 'Area A']);
        $otherArea = $this->insert('areas', $base + ['floor_id' => $floor, 'code' => 'B', 'name' => 'Area B']);
        $category = $this->insert('asset_categories', $base + ['code' => 'FIRE', 'name' => 'Fire']);
        $type = $this->insert('asset_types', $base + ['asset_category_id' => $category, 'code' => 'APAR', 'name' => 'APAR']);
        $asset = $this->insert('assets', $base + ['asset_type_id' => $type, 'area_id' => $area, 'code' => 'A1', 'name' => 'Asset A1']);
        $inactiveAsset = $this->insert('assets', $base + ['asset_type_id' => $type, 'area_id' => $otherArea, 'code' => 'B1', 'name' => 'Asset B1', 'is_active' => false]);
        $template = $this->insert('inspection_templates', $base + ['code' => 'T', 'name' => 'Template']);
        $version = $this->insert('inspection_template_versions', $base + ['template_id' => $template, 'version' => 1, 'title' => 'Inspection', 'status' => 'published']);

        return compact('owner', 'tenant', 'inspector', 'site', 'building', 'floor', 'area', 'otherArea', 'asset', 'inactiveAsset', 'version', 'type');
    }

    private function task(array $f, string $due, string $status = 'pending', ?string $asset = null): string
    {
        return $this->insert('inspection_tasks', [
            'tenant_id' => $f['tenant'], 'asset_id' => $asset ?? $f['asset'],
            'version_id' => $f['version'], 'due_at' => $due, 'status' => $status,
            'schedule_id' => null, 'source' => 'manual',
            'created_by' => $f['owner']->user_id, 'assigned_user_id' => $f['inspector']->user_id,
        ] + ($status === 'cancelled' ? [
            'cancelled_by' => $f['owner']->user_id, 'cancelled_at' => '2026-12-12 01:00:00', 'cancellation_reason' => 'Cancelled fixture',
        ] : []));
    }

    private function execution(array $f, string $task, string $status = 'completed'): string
    {
        return $this->insert('inspection_executions', [
            'tenant_id' => $f['tenant'], 'task_id' => $task, 'version_id' => $f['version'],
            'inspector_id' => $f['inspector']->user_id, 'status' => $status,
            'template_snapshot' => '{}', 'started_at' => '2026-12-01 00:00:00',
        ]);
    }

    private function revision(array $f, string $execution, int $revision, string $submitted, ?string $decision, ?string $reviewed, ?int $reviewer = null): string
    {
        $submission = $this->insert('inspection_submissions', [
            'tenant_id' => $f['tenant'], 'execution_id' => $execution, 'revision' => $revision,
            'inspector_id' => $f['inspector']->user_id, 'summary' => '{}',
            'answer_manifest' => '{}', 'submitted_at' => $submitted,
        ]);
        if ($decision !== null) {
            $this->insert('inspection_reviews', [
                'tenant_id' => $f['tenant'], 'submission_id' => $submission,
                'reviewer_id' => $reviewer ?? $f['owner']->user_id,
                'decision' => $decision, 'reviewed_at' => $reviewed,
            ]);
        }
        return $submission;
    }

    private function approved(array $f, string $due = '2026-12-10 12:00:00', ?string $asset = null, string $review = '2026-12-10 12:00:00', string $submitted = '2026-12-10 10:00:00'): string
    {
        $task = $this->task($f, $due, 'completed', $asset);
        $e = $this->execution($f, $task);

        return $this->revision($f, $e, 1, $submitted, 'approve', $review);
    }

    private function asset(array $f, string $code, ?string $area = null): string
    {
        return $this->insert('assets', [
            'tenant_id' => $f['tenant'], 'asset_type_id' => $f['type'],
            'area_id' => $area ?? $f['area'], 'code' => $code, 'name' => $code,
        ]);
    }

    private function finding(array $f, string $submission, string $severity = 'low', string $status = 'open', string $opened = '2026-12-10 12:00:00'): string
    {
        $position = DB::table('inspection_questions')->where('tenant_id', $f['tenant'])->where('version_id', $f['version'])->count() + 1;
        $q = $this->insert('inspection_questions', [
            'tenant_id' => $f['tenant'], 'version_id' => $f['version'], 'key' => 'q'.$position,
            'label' => 'Question '.$position, 'type' => 'pass_fail_na', 'position' => $position,
        ]);
        $this->insert('inspection_findings', [
            'tenant_id' => $f['tenant'], 'submission_id' => $submission, 'question_id' => $q,
            'detail' => json_encode(['label' => 'Question '.$position, 'reason' => 'Failed check'], JSON_THROW_ON_ERROR),
        ]);

        return $this->insert('corrective_findings', [
            'tenant_id' => $f['tenant'], 'submission_id' => $submission, 'question_id' => $q,
            'status' => $status, 'severity' => $severity, 'opened_at' => $opened,
        ]);
    }

    private function order(array $f, string $created = '2026-12-01 00:00:00'): string
    {
        $id = (string) Str::ulid();
        DB::table('work_orders')->insert([
            'id' => $id, 'tenant_id' => $f['tenant'], 'number' => 'WO-'.$id, 'title' => 'Work order', 'description' => 'Dashboard fixture',
            'assigned_user_id' => $f['inspector']->user_id, 'created_by' => $f['owner']->user_id,
            'priority' => 'high', 'status' => 'in_progress', 'created_at' => $created, 'updated_at' => $created,
        ]);

        return $id;
    }

    private function item(array $f, string $order, string $finding, array $values = []): string
    {
        $this->insert('finding_risk_assessments', [
            'tenant_id' => $f['tenant'], 'finding_id' => $finding, 'revision' => 1,
            'likelihood' => 3, 'impact' => 4, 'score' => 12, 'severity' => 'high', 'notes' => 'Fixture',
            'classified_by' => $f['owner']->user_id, 'classified_at' => '2026-12-01 00:00:00',
        ]);
        $plan = $this->insert('finding_action_plans', [
            'tenant_id' => $f['tenant'], 'finding_id' => $finding, 'revision' => 1, 'risk_revision' => 1,
            'root_cause' => 'Cause', 'immediate_action' => 'Action', 'corrective_action' => 'Repair',
            'preventive_action' => 'Prevention', 'acceptance_criteria' => 'Criteria',
            'created_by' => $f['owner']->user_id, 'created_at' => '2026-12-01 00:00:00',
        ]);
        $this->insert('finding_action_plan_approvals', [
            'tenant_id' => $f['tenant'], 'plan_id' => $plan,
            'approved_by' => $f['inspector']->user_id, 'approved_at' => '2026-12-01 00:00:00',
        ]);

        return $this->insert('work_order_items', [
            'tenant_id' => $f['tenant'], 'work_order_id' => $order, 'finding_id' => $finding,
            'plan_revision' => 1, 'approved_plan_id' => $plan,
        ] + $values + [
            'status' => 'assigned', 'attempt' => 1, 'due_at' => '2026-12-12 12:00:00',
            'original_due_at' => '2026-12-12 12:00:00', 'sla_hours' => 24,
        ]);
    }

    private function workReview(array $f, string $order, string $item, int $attempt, string $decision = 'verify', ?int $reviewer = null): void
    {
        $this->insert('work_order_reviews', [
            'tenant_id' => $f['tenant'], 'work_order_id' => $order, 'item_id' => $item, 'attempt' => $attempt,
            'reviewer_id' => $reviewer ?? $f['owner']->user_id, 'decision' => $decision,
            'notes' => 'Review fixture', 'manifest' => '{}', 'created_at' => '2026-12-13 10:00:00',
        ]);
    }

    private function extension(array $f, string $order, string $item, int $n = 1): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->insert('work_order_sla_extensions', [
                'tenant_id' => $f['tenant'], 'work_order_id' => $order, 'item_id' => $item,
                'old_due_at' => '2026-12-10 00:00:00', 'new_due_at' => '2026-12-12 12:00:00',
                'reason' => 'Extension', 'actor_id' => $f['owner']->user_id, 'created_at' => '2026-12-10 12:00:00',
            ]);
        }
    }

    private function report(string $area = '', string $type = 'all', string $level = 'area'): array
    {
        return $this->service()->report('2026-12-01', '2026-12-13', $area, $type, $level);
    }

    private function assignTask(array $f, string $task, ?int $id): void
    {
        DB::table('inspection_tasks')->where('tenant_id', $f['tenant'])->where('id', $task)->update(['assigned_user_id' => $id]);
    }

    private function area(array $f, string $code, ?string $floor = null): string
    {
        return $this->insert('areas', [
            'tenant_id' => $f['tenant'], 'floor_id' => $floor ?? $f['floor'], 'code' => $code, 'name' => 'Zone '.$code,
        ]);
    }

    private function assertRollup(array $base, array $rows, bool $location): void
    {
        foreach ([
            'task_total' => 'total', 'task_due' => 'due', 'task_cancelled' => 'cancelled',
            'task_approved' => 'approved_completed', 'task_on_time' => 'on_time', 'task_late' => 'late',
            'task_overdue' => 'overdue', 'task_completion_unknown' => 'completion_unknown',
        ] as $rowKey => $baseKey) {
            $this->assertSame($base['tasks'][$baseKey], array_sum(array_column($rows, $rowKey)), $rowKey);
        }
        foreach ([
            'wo_items' => 'items', 'wo_outstanding' => 'outstanding', 'wo_verified' => 'verified_count',
            'sla_eligible' => 'sla_eligible', 'sla_on_time' => 'sla_on_time', 'sla_overdue' => 'sla_overdue',
            'sla_unknown' => 'sla_unknown', 'sla_unconfigured' => 'unconfigured',
        ] as $rowKey => $baseKey) {
            $this->assertSame($base['work_orders'][$baseKey], array_sum(array_column($rows, $rowKey)), $rowKey);
        }
        if ($location) {
            $this->assertSame($base['inventory']['total'], array_sum(array_column($rows, 'assets_total')));
            $this->assertSame($base['inventory']['active'], array_sum(array_column($rows, 'assets_active')));
            foreach ([
                'findings_total' => 'total', 'findings_open' => 'open_count', 'findings_closed' => 'closed_count',
                'open_high' => 'open_high', 'open_critical' => 'open_critical',
            ] as $rowKey => $baseKey) {
                $this->assertSame($base['findings'][$baseKey], array_sum(array_column($rows, $rowKey)), $rowKey);
            }
        }
    }

    public function test_manager_gate_and_revoked_membership(): void
    {
        foreach (['viewer', 'inspector'] as $role) {
            $this->activate($role);
            try {
                $this->report();
                $this->fail('Unauthorized data.');
            } catch (AuthorizationException) {
                $this->assertFalse(KpiDashboard::canAccess());
            }
        }
        foreach (['admin', 'supervisor'] as $role) {
            $this->activate($role);
            $this->assertSame([], $this->report()['location']['rows']);
        }
        $m = $this->activate();
        $m->forceFill(['status' => 'inactive'])->save();
        $this->expectException(AuthorizationException::class);
        $this->report();
    }

    public function test_selection_strict_allowlist_and_invalid_dates(): void
    {
        $this->activate();
        $registry = app(ReportFilters::class);
        $this->assertSame(ReportFilters::TYPES, array_keys($registry->typeOptions()));
        $this->assertSame(ReportFilters::LEVELS, array_keys($registry->levelOptions()));
        foreach ([
            ['all; DROP TABLE assets', 'area', 'reportType'],
            [['all'], 'area', 'reportType'],
            ['all', 'ar.id', 'locationLevel'],
            ['all', null, 'locationLevel'],
        ] as [$type, $level, $field]) {
            try {
                $this->service()->report('2026-12-01', '2026-12-13', '', $type, $level);
                $this->fail('Invalid report selector accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $registry->validate('2026-12-14', '2026-12-13', '', 'all', 'area');
    }

    public function test_empty_scope_and_no_context_fail_closed(): void
    {
        $this->activate();
        $r = $this->report();
        $this->assertSame(['report_type' => 'all', 'location_level' => 'area'], $r['selection']);
        $this->assertSame(['rows' => [], 'truncated' => false], $r['location']);
        $this->assertSame(['rows' => [], 'truncated' => false], $r['pic']);
        $this->assertSame([], $r['priority']);
        app(TenantContext::class)->clear();
        $this->expectException(AuthorizationException::class);
        $this->report();
    }

    public function test_all_four_hierarchy_levels_reconcile_without_fanout(): void
    {
        $f = $this->fixture();
        $base = ['tenant_id' => $f['tenant']];
        $floor2 = $this->insert('floors', $base + ['building_id' => $f['building'], 'code' => 'F2', 'name' => 'Floor']);
        $building2 = $this->insert('buildings', $base + ['site_id' => $f['site'], 'code' => 'B2', 'name' => 'Building']);
        $floor3 = $this->insert('floors', $base + ['building_id' => $building2, 'code' => 'F', 'name' => 'Floor']);
        $site2 = $this->insert('sites', $base + ['code' => 'S2', 'name' => 'Site']);
        $building3 = $this->insert('buildings', $base + ['site_id' => $site2, 'code' => 'B', 'name' => 'Building']);
        $floor4 = $this->insert('floors', $base + ['building_id' => $building3, 'code' => 'F', 'name' => 'Floor']);
        foreach ([$floor2, $floor3, $floor4] as $i => $floor) {
            $a = $this->asset($f, 'A-X'.$i, $this->area($f, 'A', $floor));
            $this->task($f, '2026-12-12 00:00:00', 'pending', $a);
        }
        $s1 = $this->approved($f);
        $s2 = $this->approved($f, '2026-12-11 12:00:00', $f['inactiveAsset'], '2026-12-11 12:00:00', '2026-12-11 10:00:00');
        $o = $this->order($f);
        $this->item($f, $o, $this->finding($f, $s1, 'critical'));
        $this->item($f, $o, $this->finding($f, $s2, 'high', 'closed'), [
            'status' => 'remediated', 'remediated_at' => '2026-12-12 10:00:00',
        ]);
        foreach (['site' => 2, 'building' => 3, 'floor' => 4, 'area' => 5] as $level => $expected) {
            $r = $this->report('', 'location', $level);
            $rows = $r['location']['rows'];
            $this->assertCount($expected, $rows);
            $this->assertCount($expected, array_unique(array_column($rows, 'id')));
            $this->assertFalse($r['location']['truncated']);
            $this->assertRollup($r, $rows, true);
            $this->assertSame(1, $r['work_orders']['orders_count']);
            $this->assertSame(2, array_sum(array_column($rows, 'wo_items')));
            $this->assertArrayNotHasKey('orders_count', $rows[0]);
        }
        $siteRows = $this->report('', 'location', 'site')['location']['rows'];
        $this->assertCount(2, array_unique(array_column($siteRows, 'label')));
    }

    public function test_area_filter_limits_even_parent_groups(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        $this->task($f, '2026-12-10 12:00:00', 'pending', $f['inactiveAsset']);
        $r = $this->report($f['otherArea'], 'location', 'site');
        $this->assertCount(1, $r['location']['rows']);
        $row = $r['location']['rows'][0];
        $this->assertSame($f['site'], $row['id']);
        $this->assertSame('Site (S)', $row['label']);
        $this->assertSame(1, $row['assets_total']);
        $this->assertSame(0, $row['assets_active']);
        $this->assertSame(1, $row['task_due']);
        $this->assertSame(1, $row['task_overdue']);
        $this->assertRollup($r, [$row], true);
    }

    public function test_rates_are_computed_from_group_counts_and_unknown_is_not_zero(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        foreach (['2026-12-11 01:00:00','2026-12-11 02:00:00','2026-12-11 03:00:00'] as $due) {
            $this->task($f, $due, 'pending', $f['inactiveAsset']);
        }
        $site = $this->report('', 'location', 'site')['location']['rows'][0];
        $this->assertSame(25.0, $site['task_rate']);
        $this->assertNull($site['sla_rate']);
        $rows = array_column($this->report('', 'location')['location']['rows'], null, 'id');
        $this->assertSame(100.0, $rows[$f['area']]['task_rate']);
        $this->assertSame(0.0, $rows[$f['otherArea']]['task_rate']);
        // An invalid completed task must invalidate its group's rate, not
        // contribute a fabricated approved completion.
        $this->task($f, '2026-12-12 00:00:00', 'completed', $f['inactiveAsset']);
        $rows = array_column($this->report('', 'location')['location']['rows'], null, 'id');
        $this->assertNull($rows[$f['otherArea']]['task_rate']);
        $this->assertTrue($rows[$f['otherArea']]['anomaly']);
        $this->assertSame(100.0, $rows[$f['area']]['task_rate']);
        $this->assertNull($this->report('', 'location', 'site')['location']['rows'][0]['task_rate']);
    }

    public function test_priority_groups_use_explicit_indicators_and_limit_five(): void
    {
        $f = $this->fixture();
        $a = $this->approved($f);
        $b = $this->approved($f, '2026-12-11 12:00:00', $f['inactiveAsset'], '2026-12-11 12:00:00', '2026-12-11 10:00:00');
        $this->finding($f, $a, 'critical');
        $this->finding($f, $b, 'high');
        for ($i = 0; $i < 6; $i++) {
            $asset = $this->asset($f, 'D'.$i, $this->area($f, 'D'.$i));
            $this->task($f, '2026-12-10 12:00:00', 'pending', $asset);
        }
        $r = $this->report('', 'executive');
        $this->assertCount(5, $r['priority']);
        $this->assertSame($f['area'], $r['priority'][0]['id']);
        $this->assertSame($f['otherArea'], $r['priority'][1]['id']);
        $this->assertSame(1, $r['priority'][2]['task_overdue']);
        $this->assertSame([], $r['pic']['rows']);
    }

    public function test_current_readiness_and_priority_cohorts_are_not_confused(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f, '2026-11-10 12:00:00', null, '2026-11-10 12:00:00', '2026-11-10 10:00:00');
        $this->finding($f, $s, 'critical', 'open', '2026-11-10 12:00:00');
        $r = $this->report();
        $this->assertSame([], $r['priority']);
        $this->assertSame(1, $r['readiness']['with_high_critical']);
        $this->assertSame(0, $r['findings']['open_critical']);
    }

    public function test_pic_groups_current_assignment_and_duplicate_names_by_id(): void
    {
        $f = $this->fixture();
        $f['inspector']->user->forceFill(['name' => 'Shared Name'])->save();
        $second = TenantMembership::factory()->create(['tenant_id' => $f['tenant'], 'role' => 'inspector']);
        $second->user->forceFill(['name' => 'Shared Name'])->save();
        $s = $this->approved($f);
        $task = $this->task($f, '2026-12-12 12:00:00', 'pending');
        $this->assignTask($f, $task, $second->user_id);
        $o = $this->order($f);
        DB::table('work_orders')->where('tenant_id', $f['tenant'])->where('id', $o)->update(['assigned_user_id' => $second->user_id]);
        $this->item($f, $o, $this->finding($f, $s));
        $r = $this->report('', 'pic');
        $rows = array_column($r['pic']['rows'], null, 'id');
        $this->assertCount(2, $rows);
        $first = $rows[$f['inspector']->user_id];
        $next = $rows[$second->user_id];
        $this->assertSame('Shared Name', $first['label']);
        $this->assertSame('Shared Name', $next['label']);
        $this->assertSame(1, $first['task_approved']);
        $this->assertSame(0, $first['wo_items']);
        $this->assertSame(1, $next['task_open']);
        $this->assertSame(1, $next['wo_items']);
        $this->assertRollup($r, $r['pic']['rows'], false);
    }

    public function test_pic_not_named_for_unassigned_inactive_or_foreign_members(): void
    {
        $f = $this->fixture();
        $inactive = TenantMembership::factory()->create(['tenant_id' => $f['tenant'], 'role' => 'inspector', 'status' => 'inactive']);
        $inactive->user->forceFill(['name' => 'Inactive Private'])->save();
        $foreign = TenantMembership::factory()->create(['role' => 'inspector']);
        $foreign->user->forceFill(['name' => 'Foreign Private'])->save();
        foreach ([null, $inactive->user_id, $foreign->user_id] as $i => $pic) {
            $task = $this->task($f, '2026-12-12 0'.$i.':00:00', 'pending');
            $this->assignTask($f, $task, $pic);
        }
        $s = $this->approved($f);
        $o = $this->order($f);
        DB::table('work_orders')->where('tenant_id', $f['tenant'])->where('id', $o)->update(['assigned_user_id' => $foreign->user_id]);
        $this->item($f, $o, $this->finding($f, $s));
        $r = $this->report('', 'pic');
        $rows = array_column($r['pic']['rows'], null, 'id');
        $this->assertSame(1, $rows['unassigned']['task_due']);
        $this->assertSame(2, $rows['unavailable']['task_due']);
        $this->assertSame(1, $rows['unavailable']['wo_items']);
        $this->assertNull($rows['unassigned']['label']);
        $this->assertNull($rows['unavailable']['label']);
        $this->assertArrayNotHasKey((string) $foreign->user_id, $rows);
        $this->assertArrayNotHasKey((string) $inactive->user_id, $rows);
        $encoded = json_encode($r, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Foreign Private', $encoded);
        $this->assertStringNotContainsString('Inactive Private', $encoded);
        $this->assertRollup($r, $r['pic']['rows'], false);
    }

    public function test_pic_approval_attribution_uses_current_assignment_not_original_inspector(): void
    {
        $f = $this->fixture();
        $next = TenantMembership::factory()->create(['tenant_id' => $f['tenant'], 'role' => 'inspector']);
        $task = $this->task($f, '2026-12-10 12:00:00', 'completed');
        $e = $this->execution($f, $task);
        $this->revision($f, $e, 1, '2026-12-10 10:00:00', 'approve', '2026-12-10 11:00:00');
        $this->assignTask($f, $task, $next->user_id);
        $r = $this->report('', 'pic');
        $this->assertCount(1, $r['pic']['rows']);
        $this->assertSame((string) $next->user_id, $r['pic']['rows'][0]['id']);
        $this->assertSame(1, $r['pic']['rows'][0]['task_approved']);
    }

    public function test_pic_and_location_partial_order_scope_and_persistent_breach(): void
    {
        $f = $this->fixture();
        $s1 = $this->approved($f);
        $s2 = $this->approved($f, '2026-12-11 12:00:00', $f['inactiveAsset'], '2026-12-11 12:00:00', '2026-12-11 10:00:00');
        $o = $this->order($f);
        $item = $this->item($f, $o, $this->finding($f, $s1, 'high', 'closed'), [
            'status' => 'verified', 'remediated_at' => '2026-12-12 10:00:00',
            'original_due_at' => '2026-12-10 00:00:00', 'sla_breached_at' => '2026-12-10 00:00:00',
        ]);
        $this->workReview($f, $o, $item, 1);
        $this->extension($f, $o, $item, 2);
        $this->item($f, $o, $this->finding($f, $s2), ['status' => 'assigned']);
        $r = $this->report($f['area']);
        $this->assertSame(1, $r['work_orders']['orders_count']);
        $this->assertSame(1, $r['work_orders']['items']);
        foreach ([$r['location']['rows'], $r['pic']['rows']] as $rows) {
            $this->assertCount(1, $rows);
            $this->assertSame(1, $rows[0]['wo_items']);
            $this->assertSame(1, $rows[0]['wo_verified']);
            $this->assertSame(1, $rows[0]['sla_eligible']);
            $this->assertSame(0.0, $rows[0]['sla_rate']);
        }
        $other = $this->report($f['otherArea']);
        $this->assertSame(1, $other['location']['rows'][0]['sla_overdue']);
        $this->assertNull($other['pic']['rows'][0]['sla_rate']);
        $all = $this->report();
        $this->assertRollup($all, $all['location']['rows'], true);
        $this->assertRollup($all, $all['pic']['rows'], false);
    }

    public function test_location_group_limit_does_not_truncate_summary(): void
    {
        $f = $this->fixture();
        for ($i = 0; $i < 52; $i++) {
            $this->asset($f, 'Z'.$i, $this->area($f, 'Z'.$i));
        }
        $r = $this->report('', 'location');
        $this->assertSame(54, $r['inventory']['total']);
        $this->assertCount(50, $r['location']['rows']);
        $this->assertTrue($r['location']['truncated']);
        $this->assertSame(50, array_sum(array_column($r['location']['rows'], 'assets_total')));
    }

    public function test_pic_group_limit_preserves_special_buckets(): void
    {
        $f = $this->fixture();
        $inactive = TenantMembership::factory()->create(['tenant_id' => $f['tenant'], 'role' => 'inspector', 'status' => 'inactive']);
        foreach ([null, $inactive->user_id] as $pic) {
            $task = $this->task($f, '2026-12-12 00:00:00');
            $this->assignTask($f, $task, $pic);
        }
        for ($i = 0; $i < 52; $i++) {
            $m = TenantMembership::factory()->create(['tenant_id' => $f['tenant'], 'role' => 'inspector']);
            $task = $this->task($f, '2026-12-12 01:00:00');
            $this->assignTask($f, $task, $m->user_id);
        }
        $r = $this->report('', 'pic');
        $this->assertSame(54, $r['tasks']['due']);
        $this->assertCount(50, $r['pic']['rows']);
        $this->assertTrue($r['pic']['truncated']);
        $this->assertSame(['unassigned','unavailable'], array_column(array_slice($r['pic']['rows'], 0, 2), 'kind'));
    }

    public function test_report_type_limits_optional_queries_and_preserves_base_metrics(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        $base = app(OperationalDashboard::class)->report('2026-12-01', '2026-12-13');
        foreach (ReportFilters::TYPES as $type) {
            $r = $this->report('', $type);
            foreach (array_keys($base) as $key) {
                $this->assertSame($base[$key], $r[$key], $key);
            }
            $this->assertSame(in_array($type, ['all','executive','location'], true), $r['location']['rows'] !== []);
            $this->assertSame(in_array($type, ['all','pic'], true), $r['pic']['rows'] !== []);
        }
    }

    public function test_sql_queries_are_bounded_read_only_and_tenant_isolated(): void
    {
        $a = $this->fixture();
        $this->approved($a);
        $b = $this->fixture();
        $b['inspector']->user->forceFill(['name' => 'Secret Other Tenant'])->save();
        $s = $this->approved($b);
        $this->item($b, $this->order($b), $this->finding($b, $s, 'critical'));
        $this->actingAs($a['owner']->user);
        app(TenantContext::class)->activate($a['owner']->user, $a['tenant']);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $r = $this->report();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }
        $this->assertSame(2, $r['inventory']['total']);
        $this->assertSame(1, $r['tasks']['due']);
        $this->assertSame(0, $r['findings']['total']);
        $this->assertSame(0, $r['work_orders']['items']);
        $this->assertSame([], $r['priority']);
        $this->assertStringNotContainsString('Secret Other Tenant', json_encode($r, JSON_THROW_ON_ERROR));
        $this->assertLessThanOrEqual(75, count($queries));
        foreach ($queries as $q) {
            $this->assertMatchesRegularExpression('/^\s*(select|with)\b/i', $q['query']);
        }
        try {
            $this->report($b['area']);
            $this->fail('Foreign area accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_page_invalid_selection_does_not_change_applied_filters(): void
    {
        $f = $this->fixture();
        $page = new KpiDashboard();
        $page->mount();
        $page->from = '2026-12-05';
        $page->area = $f['area'];
        $page->reportType = 'not_allowed';
        try {
            $page->applyFilters();
            $this->fail('Invalid selection accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reportType', $e->errors());
        }
        $this->assertSame('2026-12-01', $page->appliedFrom);
        $this->assertSame('', $page->appliedArea);
        $this->assertSame('all', $page->appliedReportType);
    }

    public function test_page_drill_down_rejects_foreign_area_and_stale_identity(): void
    {
        $a = $this->fixture();
        $page = new KpiDashboard();
        $page->mount();
        $b = $this->fixture();
        $this->actingAs($a['owner']->user);
        app(TenantContext::class)->activate($a['owner']->user, $a['tenant']);
        try {
            $page->focusArea($b['area']);
            $this->fail('Foreign drill down accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $this->assertSame('', $page->appliedArea);
        $this->activate('admin', $a['tenant']);
        try {
            $page->focusArea($a['area']);
            $this->fail('Stale subject accepted.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_manager_http_page_displays_executive_and_rollups(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        $this->get('/app/'.$f['tenant'].'/kpi-dashboard')->assertOk()
            ->assertSee(__('inspectra-ui.perf_executive'))
            ->assertSee(__('inspectra-ui.perf_location'))
            ->assertSee(__('inspectra-ui.perf_pic'))
            ->assertSee(__('inspectra-ui.ops_readiness'))
            ->assertSee(__('inspectra-ui.perf_report_type'))
            ->assertSee($f['inspector']->user->name);
    }
}
