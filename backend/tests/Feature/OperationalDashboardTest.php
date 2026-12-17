<?php

namespace Tests\Feature;

use App\Filament\Tenant\Pages\KpiDashboard;
use App\Models\TenantMembership;
use App\Services\DashboardKpi;
use App\Services\OperationalDashboard;
use App\Services\FindingAnalytics;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class OperationalDashboardTest extends TestCase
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

    private function service(): OperationalDashboard
    {
        return app(OperationalDashboard::class);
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

        return compact('owner', 'tenant', 'inspector', 'floor', 'area', 'otherArea', 'asset', 'inactiveAsset', 'version', 'type');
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

    public function test_role_and_revocation_fail_closed(): void
    {
        foreach (['viewer', 'inspector'] as $role) {
            $this->activate($role);
            try {
                $this->service()->report('2026-12-01', '2026-12-13');
                $this->fail('Unauthorized report.');
            } catch (AuthorizationException) {
                $this->assertFalse(KpiDashboard::canAccess());
            }
        }
        foreach (['admin', 'supervisor'] as $role) {
            $this->activate($role);
            $this->assertSame(0, $this->service()->report('2026-12-01', '2026-12-13')['work_orders']['items']);
        }
        $m = $this->activate();
        $m->forceFill(['status' => 'inactive'])->save();
        $this->expectException(AuthorizationException::class);
        $this->service()->report('2026-12-01', '2026-12-13');
    }

    public function test_missing_context_and_invalid_filters_denied(): void
    {
        $this->activate();
        try {
            $this->service()->report('2026-02-31', '2026-12-13');
            $this->fail('Invalid date accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('from', $e->errors());
        }
        app(TenantContext::class)->clear();
        $this->expectException(AuthorizationException::class);
        $this->service()->report('2026-12-01', '2026-12-13');
    }

    public function test_empty_and_maximum_month_buckets(): void
    {
        $this->activate();
        $r = $this->service()->report('2025-12-13', '2026-12-13');
        $this->assertCount(13, $r['trend']);
        $this->assertSame('2025-12', $r['trend'][0]['month']);
        $this->assertSame('2026-12', $r['trend'][12]['month']);
        foreach ($r['trend'] as $month) {
            $this->assertSame(0, $month['due']);
            $this->assertNull($month['on_time_rate']);
        }
        $this->assertSame(0, $r['readiness']['active_assets']);
        $this->assertNull($r['readiness']['assessment_coverage']);
        $this->assertNull($r['findings']['closure_rate']);
        $this->assertNull($r['work_orders']['sla_rate']);
    }

    public function test_readiness_partitions_and_all_date_current_risk(): void
    {
        $f = $this->fixture();
        $active2 = $this->asset($f, 'A2');
        $active3 = $this->asset($f, 'A3');
        $this->asset($f, 'A4');
        // A valid November approval is considered even for a December filter.
        $s1 = $this->approved($f, '2026-11-10 12:00:00', $f['asset'], '2026-11-10 12:00:00', '2026-11-10 10:00:00');
        $this->finding($f, $s1, 'high', 'closed', '2026-11-10 12:00:00');
        $s2 = $this->approved($f, '2026-11-11 12:00:00', $active2, '2026-11-11 12:00:00', '2026-11-11 10:00:00');
        $this->finding($f, $s2, 'critical', 'open', '2026-11-11 12:00:00');
        $this->finding($f, $s2, 'high', 'open', '2026-11-11 12:00:00');
        $s3 = $this->approved($f, '2026-11-12 12:00:00', $active3, '2026-11-12 12:00:00', '2026-11-12 10:00:00');
        $this->finding($f, $s3, 'low', 'invalid', '2026-11-12 12:00:00');
        $this->approved($f, '2026-11-13 12:00:00', $f['inactiveAsset'], '2026-11-13 12:00:00', '2026-11-13 10:00:00');

        $r = $this->service()->report('2026-12-01', '2026-12-13');
        $this->assertSame(4, $r['readiness']['active_assets']);
        $this->assertSame(1, $r['readiness']['unassessed']);
        $this->assertSame(1, $r['readiness']['assessed_no_open']);
        $this->assertSame(1, $r['readiness']['assessed_open']);
        $this->assertSame(1, $r['readiness']['assessed_unknown_findings']);
        $this->assertSame(1, $r['readiness']['with_high_critical']);
        $this->assertSame(75.0, $r['readiness']['assessment_coverage']);
        $this->assertSame(0, $r['findings']['total']);
        $this->assertSame(0, $r['tasks']['total']);
        $this->assertSame(5, $r['inventory']['total']);
    }

    public function test_unassessed_asset_still_reports_open_risk_and_stale_approval_is_not_valid(): void
    {
        $f = $this->fixture();
        $task = $this->task($f, '2026-12-10 12:00:00', 'completed');
        $e = $this->execution($f, $task);
        $old = $this->revision($f, $e, 1, '2026-12-09 10:00:00', 'approve', '2026-12-09 12:00:00');
        $this->finding($f, $old, 'critical');
        $this->revision($f, $e, 2, '2026-12-10 10:00:00', 'return', '2026-12-10 11:00:00');

        $r = $this->service()->report('2026-12-01', '2026-12-13')['readiness'];
        $this->assertSame(1, $r['unassessed']);
        $this->assertSame(1, $r['with_open_findings']);
        $this->assertSame(1, $r['with_high_critical']);
        $this->assertSame(0, $r['assessed_no_open']);
    }

    public function test_type_inventory_and_area_filter(): void
    {
        $f = $this->fixture();
        $r = $this->service()->report('2026-12-01', '2026-12-13', $f['otherArea']);
        $this->assertSame(0, $r['readiness']['active_assets']);
        $this->assertSame([['category' => 'Fire', 'type' => 'APAR', 'total' => 1, 'active' => 0, 'inactive' => 1]], $r['asset_types']['rows']);
        $this->assertFalse($r['asset_types']['truncated']);
    }

    public function test_type_groups_bounded_and_totals_not_truncated(): void
    {
        $f = $this->fixture();
        $cat = DB::table('asset_types')->where('id', $f['type'])->value('asset_category_id');
        for ($i = 1; $i <= 51; $i++) {
            $type = $this->insert('asset_types', [
                'tenant_id' => $f['tenant'], 'asset_category_id' => $cat, 'code' => 'T'.$i, 'name' => 'Type '.$i,
            ]);
            $this->insert('assets', [
                'tenant_id' => $f['tenant'], 'asset_type_id' => $type, 'area_id' => $f['area'], 'code' => 'N'.$i, 'name' => 'Asset '.$i,
            ]);
        }
        $r = $this->service()->report('2026-12-01', '2026-12-13');
        $this->assertTrue($r['asset_types']['truncated']);
        $this->assertCount(50, $r['asset_types']['rows']);
        $this->assertSame(53, $r['inventory']['total']);
    }

    public function test_monthly_trend_matches_foundation_and_includes_empty_month(): void
    {
        $f = $this->fixture();
        $this->approved($f, '2026-10-31 23:59:59', null, '2026-11-01 01:00:00', '2026-10-31 20:00:00');
        $this->approved($f, '2026-12-10 12:00:00');
        $this->task($f, '2026-12-14 00:00:00', 'pending');
        $this->task($f, '2026-12-12 00:00:00', 'cancelled');
        $r = $this->service()->report('2026-10-01', '2026-12-31');
        $this->assertCount(3, $r['trend']);
        $this->assertSame(1, $r['trend'][0]['late']);
        $this->assertSame(0, $r['trend'][1]['due']);
        $this->assertNull($r['trend'][1]['on_time_rate']);
        $this->assertSame(1, $r['trend'][2]['future_due']);
        $this->assertSame(1, $r['trend'][2]['cancelled']);
        foreach (['total', 'due', 'on_time', 'late', 'overdue', 'cancelled', 'approved_completed'] as $key) {
            $this->assertSame($r['tasks'][$key], array_sum(array_column($r['trend'], $key)));
        }
        $this->assertSame(app(DashboardKpi::class)->report('2026-10-01', '2026-12-31')['tasks'], $r['tasks']);
    }

    public function test_findings_cohort_aging_and_reconciliation(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f, '2026-08-01 12:00:00', null, '2026-08-01 12:00:00', '2026-08-01 10:00:00');
        $now = now('UTC');
        foreach ([[0, 'high'], [8, 'critical'], [31, 'medium'], [91, 'unclassified']] as [$age, $severity]) {
            $this->finding($f, $s, $severity, 'open', $now->copy()->subDays($age)->format('Y-m-d H:i:s'));
        }
        $this->finding($f, $s, 'low', 'closed', '2026-12-12 00:00:00');
        $this->finding($f, $s, 'critical', 'open', '2026-08-01 00:00:00');
        $r = $this->service()->report('2026-09-01', '2026-12-13')['findings'];
        $this->assertSame(5, $r['total']);
        $this->assertSame(4, $r['open_count']);
        $this->assertSame(1, $r['closed_count']);
        $this->assertSame(20.0, $r['closure_rate']);
        foreach (['age_0_7', 'age_8_30', 'age_31_90', 'age_91_plus', 'open_high', 'open_critical', 'unclassified'] as $key) {
            $this->assertSame(1, $r[$key], $key);
        }
        $legacy = app(FindingAnalytics::class)->report('2026-09-01', '2026-12-13');
        $this->assertSame($legacy['total'], $r['total']);
        $this->assertSame($legacy['closed'], $r['closed_count']);
        $this->assertEquals($legacy['closure'], $r['closure_rate']);
    }

    public function test_unknown_finding_state_and_future_opening_not_silent(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f);
        $this->finding($f, $s, 'invalid', 'invalid');
        $this->finding($f, $s, 'high', 'open', '2026-12-14 00:00:00');
        $r = $this->service()->report('2026-12-01', '2026-12-31')['findings'];
        $this->assertSame(1, $r['unknown_status']);
        $this->assertSame(1, $r['unknown_severity']);
        $this->assertSame(1, $r['future_opened']);
        $this->assertNull($r['closure_rate']);
        $this->assertSame(0, $r['age_0_7']);
    }

    public function test_work_order_item_scope_partial_completion_and_distinct_orders(): void
    {
        $f = $this->fixture();
        $s1 = $this->approved($f);
        $s2 = $this->approved($f, '2026-12-11 12:00:00', $f['inactiveAsset'], '2026-12-11 12:00:00', '2026-12-11 10:00:00');
        $order = $this->order($f);
        $closed = $this->finding($f, $s1, 'high', 'closed');
        $item = $this->item($f, $order, $closed, ['status' => 'verified', 'remediated_at' => '2026-12-12 10:00:00']);
        $this->workReview($f, $order, $item, 1);
        $this->item($f, $order, $this->finding($f, $s2), ['status' => 'in_progress']);
        $r = $this->service()->report('2026-12-01', '2026-12-13')['work_orders'];
        $this->assertSame(1, $r['orders_count']);
        $this->assertSame(2, $r['items']);
        $this->assertSame(1, $r['verified_count']);
        $this->assertSame(1, $r['outstanding']);
        $filtered = $this->service()->report('2026-12-01', '2026-12-13', $f['otherArea'])['work_orders'];
        $this->assertSame(1, $filtered['orders_count']);
        $this->assertSame(1, $filtered['items']);
        $this->assertSame(0, $filtered['verified_count']);
    }

    public function test_sla_uses_remediation_current_deadline_and_persistent_breach(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f);
        $o = $this->order($f);
        $this->item($f, $o, $this->finding($f, $s), ['status' => 'remediated', 'remediated_at' => '2026-12-12 12:00:00']);
        $breach = $this->item($f, $o, $this->finding($f, $s), [
            'status' => 'remediated', 'attempt' => 2, 'remediated_at' => '2026-12-12 11:00:00',
            'original_due_at' => '2026-12-10 00:00:00', 'sla_breached_at' => '2026-12-10 00:00:00',
        ]);
        $this->extension($f, $o, $breach, 2);
        $this->workReview($f, $o, $breach, 1, 'return');
        $this->item($f, $o, $this->finding($f, $s), ['status' => 'remediated', 'remediated_at' => '2026-12-12 12:00:01']);
        $this->item($f, $o, $this->finding($f, $s), ['status' => 'assigned']);
        $this->item($f, $o, $this->finding($f, $s), ['due_at' => null, 'original_due_at' => null, 'sla_hours' => null]);
        $r = $this->service()->report('2026-12-01', '2026-12-13')['work_orders'];
        $this->assertSame(5, $r['items']);
        $this->assertSame(3, $r['sla_eligible']);
        $this->assertSame(1, $r['sla_on_time']);
        $this->assertSame(2, $r['sla_late']);
        $this->assertSame(33.3, $r['sla_rate']);
        $this->assertSame(1, $r['sla_overdue']);
        $this->assertSame(1, $r['unconfigured']);
        $this->assertSame(1, $r['extended_items']);
        $this->assertSame(1, $r['rework_items']);
        $this->assertSame(1, $r['recorded_breach']);
        $this->assertSame(2, $r['after_original_deadline']);
    }

    public function test_verification_requires_current_independent_review_and_closed_finding(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f);
        $o = $this->order($f);
        $data = ['status' => 'verified', 'attempt' => 2, 'remediated_at' => '2026-12-12 10:00:00'];
        $valid = $this->item($f, $o, $this->finding($f, $s, 'high', 'closed'), $data);
        $this->workReview($f, $o, $valid, 1, 'return');
        $this->workReview($f, $o, $valid, 2);
        $stale = $this->item($f, $o, $this->finding($f, $s, 'high', 'closed'), $data);
        $this->workReview($f, $o, $stale, 1);
        $self = $this->item($f, $o, $this->finding($f, $s, 'high', 'closed'), $data);
        $this->workReview($f, $o, $self, 2, 'verify', $f['inspector']->user_id);
        $stillOpen = $this->item($f, $o, $this->finding($f, $s), $data);
        $this->workReview($f, $o, $stillOpen, 2);
        $r = $this->service()->report('2026-12-01', '2026-12-13')['work_orders'];
        $this->assertSame(4, $r['items']);
        $this->assertSame(1, $r['verified_count']);
        $this->assertSame(3, $r['verification_unknown']);
        $this->assertSame(4, $r['remediated_count']);
    }

    public function test_sla_timing_anomalies_and_work_order_created_cohort(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f);
        $old = $this->order($f, '2026-11-30 23:59:59');
        $this->item($f, $old, $this->finding($f, $s), ['status' => 'remediated', 'remediated_at' => '2026-12-12 10:00:00']);
        $o = $this->order($f);
        $this->item($f, $o, $this->finding($f, $s), ['status' => 'remediated']);
        $this->item($f, $o, $this->finding($f, $s), ['status' => 'invalid']);
        $this->item($f, $o, $this->finding($f, $s), ['status' => 'remediated', 'remediated_at' => '2026-12-12 10:00:00']);
        $r = $this->service()->report('2026-12-01', '2026-12-13')['work_orders'];
        $this->assertSame(3, $r['items']);
        $this->assertSame(1, $r['orders_count']);
        $this->assertSame(2, $r['sla_unknown']);
        $this->assertSame(1, $r['unknown_status']);
        $this->assertSame(1, $r['sla_eligible']);
        $this->assertNull($r['sla_rate']);
    }

    public function test_all_operational_queries_are_tenant_isolated_and_read_only(): void
    {
        $a = $this->fixture();
        $sa = $this->approved($a);
        $this->item($a, $this->order($a), $this->finding($a, $sa));
        $b = $this->fixture();
        $sb = $this->approved($b);
        $ob = $this->order($b);
        $this->item($b, $ob, $this->finding($b, $sb, 'critical'));
        $this->item($b, $ob, $this->finding($b, $sb, 'critical'));
        $this->actingAs($a['owner']->user);
        app(TenantContext::class)->activate($a['owner']->user, $a['tenant']);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $r = $this->service()->report('2026-12-01', '2026-12-13');
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }
        $this->assertSame(1, $r['readiness']['active_assets']);
        $this->assertSame(0, $r['readiness']['with_high_critical']);
        $this->assertSame(1, $r['findings']['total']);
        $this->assertSame(1, $r['work_orders']['items']);
        $this->assertSame(1, $r['trend'][0]['due']);
        $this->assertLessThanOrEqual(50, count($queries));
        foreach ($queries as $q) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $q['query']);
        }
        try {
            $this->service()->report('2026-12-01', '2026-12-13', $b['area']);
            $this->fail('Foreign area accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_manager_page_displays_operational_sections(): void
    {
        $m = $this->activate();
        $this->get('/app/'.$m->tenant_id.'/kpi-dashboard')->assertOk()
            ->assertSee(__('inspectra-ui.ops_readiness'))
            ->assertSee(__('inspectra-ui.ops_trend'))
            ->assertSee(__('inspectra-ui.ops_findings'))
            ->assertSee(__('inspectra-ui.ops_work_orders'));
    }
}
