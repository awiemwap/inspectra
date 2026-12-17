<?php

namespace Tests\Feature;

use App\Filament\Tenant\Pages\KpiDashboard;
use App\Models\TenantMembership;
use App\Services\DashboardKpi;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class DashboardKpiTest extends TestCase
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

    private function service(): DashboardKpi
    {
        return app(DashboardKpi::class);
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

        return compact('owner', 'tenant', 'inspector', 'floor', 'area', 'otherArea', 'asset', 'inactiveAsset', 'version');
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

    private function revision(array $f, string $execution, int $revision, string $submitted, ?string $decision, ?string $reviewed, ?int $reviewer = null): void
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
    }

    public function test_missing_tenant_context_denied(): void
    {
        $this->actingAs(TenantMembership::factory()->create(['role' => 'owner'])->user);
        app(TenantContext::class)->clear();
        $this->assertFalse(KpiDashboard::canAccess());
        $this->expectException(AuthorizationException::class);
        $this->service()->report('2026-12-01', '2026-12-13');
    }

    public function test_role_matrix_enforced_at_service_and_page(): void
    {
        foreach (['owner', 'admin', 'supervisor', 'viewer', 'inspector'] as $role) {
            $this->activate($role);
            $allowed = in_array($role, ['owner', 'admin', 'supervisor'], true);
            $this->assertSame($allowed, KpiDashboard::canAccess());
            if ($allowed) {
                $this->assertSame(0, $this->service()->report('2026-12-01', '2026-12-13')['tasks']['due']);
            } else {
                foreach ([
                    fn () => $this->service()->report('2026-12-01', '2026-12-13'),
                    fn () => $this->service()->areaOptions(),
                    fn () => $this->service()->validateFilters('2026-12-01', '2026-12-13'),
                ] as $attempt) {
                    try {
                        $attempt();
                        $this->fail('Expected authorization failure.');
                    } catch (AuthorizationException) {
                        $this->assertFalse($allowed);
                    }
                }
            }
        }
    }

    public function test_revoked_membership_and_role_rechecked(): void
    {
        $m = $this->activate();
        $service = $this->service();
        $this->assertTrue($service->canView());

        $m->forceFill(['role' => 'viewer'])->save();
        $this->assertFalse($service->canView());
        $m->forceFill(['role' => 'owner', 'status' => 'inactive'])->save();
        $this->expectException(AuthorizationException::class);
        $service->report('2026-12-01', '2026-12-13');
    }

    public function test_tenant_inventory_task_and_option_isolation(): void
    {
        $a = $this->fixture();
        $this->task($a, '2026-12-10 00:00:00');
        $b = $this->fixture();
        $this->task($b, '2026-12-10 00:00:00');
        $this->task($b, '2026-12-11 00:00:00');

        $this->actingAs($a['owner']->user);
        app(TenantContext::class)->activate($a['owner']->user, $a['tenant']);
        $service = $this->service();
        $r = $service->report('2026-12-01', '2026-12-13');
        $this->assertSame(['total' => 2, 'active' => 1, 'inactive' => 1], $r['inventory']);
        $this->assertSame(1, $r['tasks']['due']);
        $options = $service->areaOptions()['options'];
        $this->assertArrayHasKey($a['area'], $options);
        $this->assertArrayNotHasKey($b['area'], $options);

        $filtered = $service->report('2026-12-01', '2026-12-13', $a['otherArea']);
        $this->assertSame(['total' => 1, 'active' => 0, 'inactive' => 1], $filtered['inventory']);
        $this->assertSame(0, $filtered['tasks']['due']);
    }

    public function test_foreign_area_cannot_be_used_as_filter(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();
        $this->actingAs($a['owner']->user);
        app(TenantContext::class)->activate($a['owner']->user, $a['tenant']);
        try {
            $this->service()->report('2026-12-01', '2026-12-13', $b['area']);
            $this->fail('Foreign area was accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_strict_filter_validation_and_366_day_limit(): void
    {
        $this->activate();
        $service = $this->service();

        $valid = $service->validateFilters('2024-01-01', '2024-12-31');
        $this->assertSame('2025-01-01 00:00:00', $valid['end_exclusive']);

        foreach ([
            ['2026-02-29', '2026-03-01', '', 'from'],
            ['2026-12-01T00:00:00Z', '2026-12-13', '', 'from'],
            [[], '2026-12-13', '', 'from'],
            ['2026-12-13', '2026-12-12', '', 'to'],
            ['2024-01-01', '2025-01-01', '', 'to'],
            ['2026-12-01', '2026-12-13', '../../admin', 'area'],
        ] as [$from, $to, $area, $key]) {
            try {
                $service->report($from, $to, $area);
                $this->fail('Invalid filter was accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($key, $e->errors());
            }
        }
    }

    public function test_utc_cohort_cancellation_and_overdue_boundaries(): void
    {
        $f = $this->fixture();
        $this->task($f, '2026-12-12 23:59:59');
        $this->task($f, '2026-12-13 00:00:00');
        $this->task($f, '2026-12-13 12:00:00', 'submitted');
        $this->task($f, '2026-12-13 23:59:59');
        $this->task($f, '2026-12-13 01:00:00', 'cancelled');
        $this->task($f, '2026-12-14 00:00:00');
        $r = $this->service()->report('2026-12-13', '2026-12-13')['tasks'];

        $this->assertSame(4, $r['total']);
        $this->assertSame(3, $r['due']);
        $this->assertSame(1, $r['cancelled']);
        $this->assertSame(1, $r['overdue']);
        $this->assertSame(1, $r['future_due']);
        $this->assertSame(1, $r['submitted']);
        $this->assertSame(0.0, $r['on_time_rate']);
    }

    public function test_latest_review_time_not_submission_time_controls_compliance(): void
    {
        $f = $this->fixture();
        $onTime = $this->task($f, '2026-12-10 12:00:00', 'completed');
        $e = $this->execution($f, $onTime);
        $this->revision($f, $e, 1, '2026-12-09 00:00:00', 'return', '2026-12-09 01:00:00');
        $this->revision($f, $e, 2, '2026-12-10 10:00:00', 'approve', '2026-12-10 12:00:00');

        $late = $this->task($f, '2026-12-11 12:00:00', 'completed');
        $e = $this->execution($f, $late);
        $this->revision($f, $e, 1, '2026-12-11 10:00:00', 'approve', '2026-12-11 12:00:01');

        $pending = $this->task($f, '2026-12-12 12:00:00', 'submitted');
        $e = $this->execution($f, $pending, 'submitted');
        $this->revision($f, $e, 1, '2026-12-12 10:00:00', null, null);
        $this->task($f, '2026-12-12 14:00:00', 'cancelled');

        $r = $this->service()->report('2026-12-01', '2026-12-13')['tasks'];
        $this->assertSame(4, $r['total']);
        $this->assertSame(3, $r['due']);
        $this->assertSame(2, $r['approved_completed']);
        $this->assertSame(1, $r['on_time']);
        $this->assertSame(1, $r['late']);
        $this->assertSame(0, $r['completion_unknown']);
        $this->assertSame(33.3, $r['on_time_rate']);
    }

    public function test_anomalous_completed_records_never_count_as_approved(): void
    {
        $f = $this->fixture();
        $this->task($f, '2026-12-09 12:00:00', 'completed');
        $t = $this->task($f, '2026-12-10 12:00:00', 'completed');
        $e = $this->execution($f, $t);
        $this->revision($f, $e, 1, '2026-12-08 10:00:00', 'approve', '2026-12-08 12:00:00');
        // Deliberately inconsistent fixture: newer returned revision must invalidate the old approval.
        $this->revision($f, $e, 2, '2026-12-10 10:00:00', 'return', '2026-12-10 11:00:00');
        $t = $this->task($f, '2026-12-11 12:00:00', 'completed');
        $e = $this->execution($f, $t);
        $this->revision($f, $e, 1, '2026-12-11 10:00:00', 'approve', '2026-12-14 12:00:00');
        $t = $this->task($f, '2026-12-12 12:00:00', 'completed');
        $e = $this->execution($f, $t);
        $this->revision($f, $e, 1, '2026-12-12 10:00:00', 'approve', '2026-12-12 11:00:00', $f['inspector']->user_id);

        $this->task($f, '2026-12-12 13:00:00', 'invalid');
        $r = $this->service()->report('2026-12-01', '2026-12-13')['tasks'];
        $this->assertSame(1, $r['unknown_status']);
        $this->assertSame(0, $r['overdue']);
        $this->assertSame(4, $r['completion_unknown']);
        $this->assertSame(0, $r['approved_completed']);
        $this->assertNull($r['on_time_rate']);
    }

    public function test_empty_cohort_and_current_inventory_independent_of_date(): void
    {
        $f = $this->fixture();
        $this->task($f, '2026-12-10 00:00:00');
        $r = $this->service()->report('2026-01-01', '2026-01-02');

        $this->assertSame(2, $r['inventory']['total']);
        $this->assertSame(0, $r['tasks']['total']);
        $this->assertSame(0, $r['tasks']['overdue']);
        $this->assertNull($r['tasks']['on_time_rate']);
    }

    public function test_report_executes_only_bounded_select_queries(): void
    {
        $f = $this->fixture();
        for ($i = 1; $i <= 25; $i++) {
            $this->task($f, sprintf('2026-12-10 00:%02d:00', $i));
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $r = $this->service()->report('2026-12-01', '2026-12-13');
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }
        $this->assertSame(25, $r['tasks']['due']);
        $this->assertLessThanOrEqual(20, count($queries));
        foreach ($queries as $q) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $q['query']);
        }
    }

    public function test_area_search_is_bounded_and_preserves_applied_selection(): void
    {
        $f = $this->fixture();
        $selected = '';
        for ($i = 1; $i <= 205; $i++) {
            $selected = $this->insert('areas', [
                'tenant_id' => $f['tenant'], 'floor_id' => $f['floor'],
                'name' => sprintf('Zone %03d', $i), 'code' => sprintf('Z%03d', $i),
            ]);
        }

        $options = $this->service()->areaOptions('', $selected);
        $this->assertTrue($options['truncated']);
        $this->assertCount(201, $options['options']);
        $this->assertArrayHasKey($selected, $options['options']);
        $searched = $this->service()->areaOptions('Zone 205');
        $this->assertFalse($searched['truncated']);
        $this->assertSame([$selected => 'Site / Building / Floor / Zone 205 (Z205)'], $searched['options']);
    }

    public function test_manager_can_open_kpi_page_and_viewer_keeps_default_dashboard(): void
    {
        $m = $this->activate();
        $path = '/app/'.$m->tenant_id;
        $this->get($path.'/kpi-dashboard')->assertOk()->assertSee(__('inspectra-ui.kpi_dashboard'));

        $viewer = TenantMembership::factory()->create(['tenant_id' => $m->tenant_id, 'role' => 'viewer']);
        $this->actingAs($viewer->user);
        $this->get($path)->assertOk();
        $this->get($path.'/kpi-dashboard')->assertForbidden();
    }

    public function test_hydration_rejects_different_user_in_same_tenant(): void
    {
        $m = $this->activate();
        $page = new KpiDashboard();
        $page->mount();
        $this->activate('admin', $m->tenant_id);

        try {
            $page->hydrate();
            $this->fail('Stale page subject accepted.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}
