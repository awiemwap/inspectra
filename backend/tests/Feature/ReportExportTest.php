<?php

namespace Tests\Feature;

use App\Filament\Tenant\Pages\KpiDashboard;
use App\Models\TenantMembership;
use App\Services\DashboardKpi;
use App\Services\OperationalDashboard;
use App\Services\PerformanceDashboard;
use App\Services\ReportFilters;
use App\Services\ReportExportDocument;
use App\Services\ReportExportToken;
use App\Services\ReportExportService;
use App\Services\ReportExportWriters;
use App\Services\ReportSnapshot;
use App\Support\Ui\UserPreferences;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use DOMDocument;
use DOMXPath;
use ZipArchive;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class ReportExportTest extends TestCase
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

    private function service(): ReportExportService
    {
        return app(ReportExportService::class);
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

    private function document(string $area = '', string $type = 'all', string $level = 'area'): array
    {
        return $this->service()->document('2026-12-01', '2026-12-13', $area, $type, $level);
    }

    private function scope(string $area = '', string $type = 'all', string $level = 'area'): array
    {
        $filters = app(ReportFilters::class)->validate('2026-12-01', '2026-12-13', $area, $type, $level);

        return app(ReportExportToken::class)->issue($filters, $filters);
    }

    private function url(string $tenant): string
    {
        return '/app/'.$tenant.'/report-download';
    }

    private function metric(array $doc, string $section, string $key, string $group = ''): array
    {
        foreach ($doc['rows'] as $row) {
            if ($row[0] === $section && $row[2] === $group && $row[4] === $key) {
                return $row;
            }
        }
        $this->fail('Metric missing: '.$section.'/'.$group.'/'.$key);
    }

    private function csvRows(string $bytes): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $bytes);
        $fp = fopen('php://memory', 'w+b');
        fwrite($fp, substr($bytes, 3));
        rewind($fp);
        $rows = [];
        try {
            while (($row = fgetcsv($fp, null, ',', '"', '')) !== false) {
                $rows[] = $row;
            }
        } finally {
            fclose($fp);
        }

        return $rows;
    }

    private function sample(array $rows): array
    {
        return [
            'title' => 'Reports',
            'as_of' => '2026-12-13 12:00:00',
            'selection' => ['report_type' => 'all', 'location_level' => 'area'],
            'headers' => ['Section code','Section','Group ID','Group','Metric code','Indicator','Value','Unit'],
            'rows' => $rows,
        ];
    }

    private function sheet(string $bytes): array
    {
        $file = tempnam(sys_get_temp_dir(), 'inspectra-test-');
        $this->assertIsString($file);
        $zip = new ZipArchive;
        try {
            file_put_contents($file, $bytes);
            $this->assertTrue($zip->open($file) === true);
            try {
                $this->assertSame(6, $zip->numFiles);
                $this->assertSame([
                    '[Content_Types].xml','_rels/.rels','xl/workbook.xml',
                    'xl/_rels/workbook.xml.rels','xl/styles.xml','xl/worksheets/sheet1.xml',
                ], array_map(fn ($i) => $zip->getNameIndex($i), range(0, 5)));
                foreach (range(0, 5) as $i) {
                    $xml = $zip->getFromIndex($i);
                    $dom = new DOMDocument;
                    $this->assertTrue($dom->loadXML($xml, LIBXML_NONET));
                }
                $source = $zip->getFromName('xl/worksheets/sheet1.xml');
            } finally {
                $zip->close();
            }
        } finally {
            unlink($file);
        }
        $dom = new DOMDocument;
        $dom->loadXML($source, LIBXML_NONET);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        return [$source, $xpath];
    }

    public function test_document_matches_dashboard_scope_and_metrics(): void
    {
        $f = $this->fixture();
        $s = $this->approved($f);
        $o = $this->order($f);
        $this->item($f, $o, $this->finding($f, $s, 'high'));
        $r = app(PerformanceDashboard::class)->report('2026-12-01', '2026-12-13', $f['area']);
        $doc = $this->document($f['area']);
        $this->assertSame($r['as_of'].' UTC', $this->metric($doc, 'meta', 'as_of_utc')[6]);
        $this->assertSame($f['area'], $this->metric($doc, 'meta', 'area_id')[6]);
        $this->assertSame($r['inventory']['total'], $this->metric($doc, 'inventory', 'total')[6]);
        $this->assertSame($r['tasks']['due'], $this->metric($doc, 'inspections', 'due')[6]);
        $this->assertSame($r['tasks']['on_time_rate'], $this->metric($doc, 'inspections', 'on_time_rate')[6]);
        $this->assertSame('%', $this->metric($doc, 'inspections', 'on_time_rate')[7]);
        $this->assertSame($r['findings']['open_high'], $this->metric($doc, 'findings', 'open_high')[6]);
        $this->assertSame($r['work_orders']['items'], $this->metric($doc, 'work_orders', 'items')[6]);
        $this->assertSame($r['location']['rows'][0]['wo_items'], $this->metric($doc, 'location', 'wo_items', $f['area'])[6]);
        $this->assertSame(1, $this->metric($doc, 'pic', 'wo_items', (string) $f['inspector']->user_id)[6]);
        $this->assertSame(0, DB::connection()->transactionLevel());
    }

    public function test_report_type_allowlist_selects_only_explicit_sections(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        foreach ([
            'executive' => ['meta','executive','priority'],
            'inventory' => ['meta','inventory','readiness','asset_types'],
            'inspections' => ['meta','inspections','trend'],
            'findings' => ['meta','findings'],
            'work_orders' => ['meta','work_orders'],
            'location' => ['meta','location'],
            'pic' => ['meta','pic'],
        ] as $type => $sections) {
            $doc = $this->document('', $type);
            $this->assertSame($sections, array_values(array_unique(array_column($doc['rows'], 0))));
        }
        $this->expectException(ValidationException::class);
        $this->service()->document('2026-12-01', '2026-12-13', '', 'arbitrary_sql', 'area');
    }

    public function test_empty_rates_remain_null_and_counts_zero(): void
    {
        $this->activate();
        $doc = $this->document('', 'executive');
        $this->assertSame(0, $this->metric($doc, 'executive', 'assets_active')[6]);
        $this->assertNull($this->metric($doc, 'executive', 'on_time_rate')[6]);
        $this->assertSame('%', $this->metric($doc, 'executive', 'on_time_rate')[7]);
        $this->assertIsString($this->metric($doc, 'priority', 'empty')[6]);
    }

    public function test_group_cap_note_and_summary_not_truncated(): void
    {
        $f = $this->fixture();
        for ($i = 0; $i < 52; $i++) {
            $area = $this->insert('areas', ['tenant_id' => $f['tenant'], 'floor_id' => $f['floor'], 'code' => 'Z'.$i, 'name' => 'Zone '.$i]);
            $this->asset($f, 'Z'.$i, $area);
        }
        $doc = $this->document();
        $this->assertSame(54, $this->metric($doc, 'inventory', 'total')[6]);
        $this->assertIsString($this->metric($doc, 'location', 'truncated')[6]);
        $rows = array_filter($doc['rows'], fn ($r) => $r[0] === 'location' && $r[4] === 'assets_total');
        $this->assertCount(50, $rows);
        $this->assertLessThanOrEqual(ReportExportDocument::MAX_ROWS, count($doc['rows']));
    }

    public function test_service_rejects_viewer_and_inspector(): void
    {
        foreach (['viewer','inspector'] as $role) {
            $this->activate($role);
            try {
                $this->document();
                $this->fail('Non-manager export allowed.');
            } catch (AuthorizationException) {
                $this->assertFalse(KpiDashboard::canAccess());
            }
        }
    }

    public function test_service_rejects_foreign_area(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();
        $this->actingAs($a['owner']->user);
        app(TenantContext::class)->activate($a['owner']->user, $a['tenant']);
        try {
            $this->document($b['area']);
            $this->fail('Foreign area allowed.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
            $this->assertSame(0, DB::connection()->transactionLevel());
        }
    }

    public function test_scope_is_encrypted_validated_and_tamper_denied(): void
    {
        $f = $this->fixture();
        $scope = $this->scope($f['area'], 'inventory', 'floor');
        $this->assertSame($f['tenant'], $scope['tenant']);
        $this->assertStringNotContainsString($f['area'], $scope['token']);
        $filters = app(ReportExportToken::class)->consume($scope['token']);
        $this->assertSame($f['area'], $filters['area']);
        $this->assertSame('inventory', $filters['report_type']);
        $this->assertSame('floor', $filters['location_level']);
        $bad = ($scope['token'][0] === 'A' ? 'B' : 'A').substr($scope['token'], 1);
        $this->postJson($this->url($scope['tenant']), ['scope' => $bad, 'format' => 'csv'])->assertForbidden();
    }

    public function test_expired_scope_cannot_download(): void
    {
        $f = $this->fixture();
        $scope = $this->scope();
        $this->travelTo(Carbon::parse('2026-12-13 12:15:01', 'UTC'));
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'csv'])->assertForbidden();
    }

    public function test_same_tenant_different_active_manager_cannot_replay_token(): void
    {
        $f = $this->fixture();
        $scope = $this->scope();
        $this->activate('admin', $f['tenant']);
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'csv'])->assertForbidden();
    }

    public function test_same_actor_second_tenant_cannot_replay_token(): void
    {
        $f = $this->fixture();
        $scope = $this->scope();
        $other = TenantMembership::factory()->create(['user_id' => $f['owner']->user_id, 'role' => 'owner']);
        $this->postJson($this->url($other->tenant_id), ['scope' => $scope['token'], 'format' => 'csv'])->assertForbidden();
    }

    public function test_revoked_membership_and_role_cannot_use_old_scope(): void
    {
        $f = $this->fixture();
        $scope = $this->scope();
        $f['owner']->forceFill(['role' => 'viewer'])->save();
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'pdf'])->assertForbidden();
        $f['owner']->forceFill(['role' => 'owner', 'status' => 'inactive'])->save();
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'xlsx'])->assertForbidden();
    }

    public function test_guest_download_rejected(): void
    {
        $f = $this->fixture();
        $scope = $this->scope();
        auth()->logout();
        app(TenantContext::class)->clear();
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'csv'])->assertUnauthorized();
    }

    public function test_csv_post_uses_only_applied_token_scope_and_private_headers(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        $scope = $this->scope($f['area'], 'inventory', 'site');
        $response = $this->post($this->url($f['tenant']), [
            'scope' => $scope['token'], 'format' => 'csv', 'area' => $f['otherArea'],
            'from' => '1900-01-01', 'reportType' => 'pic', 'tenant_id' => 'not-trusted',
        ])->assertOk();
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('inspectra-inventory-', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $rows = $this->csvRows($response->getContent());
        $body = array_slice($rows, 1);
        $this->assertSame(['meta','inventory','readiness','asset_types'], array_values(array_unique(array_column($body, 0))));
        $metadata = array_values(array_filter($body, fn ($r) => $r[0] === 'meta' && $r[4] === 'area_id'));
        $this->assertSame($f['area'], $metadata[0][6]);
    }

    public function test_invalid_format_rejected_by_server(): void
    {
        $f = $this->fixture();
        $scope = $this->scope();
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => ['xlsx']])
            ->assertUnprocessable()->assertJsonValidationErrors('exportFormat');
        $this->postJson($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => '../public/file'])
            ->assertUnprocessable()->assertJsonValidationErrors('exportFormat');
    }

    public function test_xlsx_and_pdf_post_are_real_formats_and_no_stored_artifacts(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $scope = $this->scope('', 'executive');
        $xlsx = $this->post($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'xlsx'])->assertOk();
        $xlsx->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith("PK\x03\x04", $xlsx->getContent());
        $this->sheet($xlsx->getContent());
        $pdf = $this->post($this->url($f['tenant']), ['scope' => $scope['token'], 'format' => 'pdf'])->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('%%EOF', $pdf->getContent());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_csv_formula_injection_neutralized_for_text_not_numeric_values(): void
    {
        $dangerous = ['=SUM(1,2)', '  +1', '-1+2', '@A1', "\t=1", "＠SUM(A1)", "＝1", "\u{FEFF}=1", "\r\n=1"];
        $rows = [];
        foreach ($dangerous as $value) {
            $rows[] = ['pic','PIC','000123',$value,'task_due','Indicator',-1,''];
        }
        $rows[] = ['pic','PIC','000124','Normal, "quoted"','task_rate','Indicator',null,'%'];
        $csv = app(ReportExportWriters::class)->encode($this->sample($rows), 'csv');
        $parsed = $this->csvRows($csv);
        foreach ($dangerous as $index => $value) {
            $this->assertSame("'".$value, $parsed[$index + 1][3]);
            $this->assertSame('-1', $parsed[$index + 1][6]);
        }
        $this->assertSame('Normal, "quoted"', $parsed[count($parsed) - 1][3]);
        $this->assertSame('', $parsed[count($parsed) - 1][6]);
    }

    public function test_xlsx_explicit_string_numeric_and_blank_cells_no_formulas(): void
    {
        $bytes = app(ReportExportWriters::class)->encode($this->sample([
            ['pic','PIC','000123','=SUM(1,2)','task_rate','Indicator',33.3,'%'],
            ['pic','PIC','000123','Anggota 中文 & <test>','sla_rate','Indicator',null,'%'],
            ['pic','PIC','000124','Normal','task_due','Indicator',0,''],
        ]), 'xlsx');
        [$source, $xpath] = $this->sheet($bytes);
        $this->assertSame(0, $xpath->query('//m:f')->length);
        $this->assertSame('inlineStr', $xpath->evaluate('string(//m:c[@r="C2"]/@t)'));
        $this->assertSame('000123', $xpath->evaluate('string(//m:c[@r="C2"]/m:is/m:t)'));
        $this->assertSame('=SUM(1,2)', $xpath->evaluate('string(//m:c[@r="D2"]/m:is/m:t)'));
        $this->assertSame('n', $xpath->evaluate('string(//m:c[@r="G2"]/@t)'));
        $this->assertSame('33.3', $xpath->evaluate('string(//m:c[@r="G2"]/m:v)'));
        $this->assertSame('', $xpath->evaluate('string(//m:c[@r="G3"]/m:v)'));
        $this->assertSame('0', $xpath->evaluate('string(//m:c[@r="G4"]/m:v)'));
        $this->assertSame('Anggota 中文 & <test>', $xpath->evaluate('string(//m:c[@r="D3"]/m:is/m:t)'));
        $this->assertStringNotContainsString('externalLink', $source);
    }

    public function test_xlsx_xml_invalid_controls_and_reserved_sequences_are_escaped(): void
    {
        $bytes = app(ReportExportWriters::class)->encode($this->sample([
            ['pic','PIC','id',"A\x01B _x000D_ & < >",'task_due','Indicator',1,''],
        ]), 'xlsx');
        [$source, $xpath] = $this->sheet($bytes);
        $this->assertSame("A\u{FFFD}B _x005F_x000D_ & < >", $xpath->evaluate('string(//m:c[@r="D2"]/m:is/m:t)'));
        $this->assertStringNotContainsString("\x01", $source);
    }

    public function test_pdf_pagination_xref_literal_escape_and_unicode_fallback(): void
    {
        $rows = [];
        for ($i = 0; $i < 140; $i++) {
            $rows[] = ['pic','PIC','g'.$i,'Test (literal) \\ 中文','task_due','Indicator '.$i,$i,''];
        }
        $pdf = app(ReportExportWriters::class)->encode($this->sample($rows), 'pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertSame(1, preg_match('/\/Type \/Pages \/Kids \[[^\]]*\] \/Count (\d+)/', $pdf, $pages));
        $this->assertGreaterThan(1, (int) $pages[1]);
        $this->assertSame(1, preg_match('/startxref\n(\d+)\n%%EOF/', $pdf, $xref));
        $this->assertSame('xref', substr($pdf, (int) $xref[1], 4));
        $this->assertStringContainsString('\\(literal\\)', $pdf);
        $this->assertStringContainsString('[U+4E2D]', $pdf);
        $this->assertStringContainsString('Indicator 139', $pdf);
        preg_match_all('/^(\d{10}) 00000 n $/m', $pdf, $offsets);
        foreach ($offsets[1] as $index => $offset) {
            $this->assertStringStartsWith(($index + 1).' 0 obj', substr($pdf, (int) $offset));
        }
    }

    public function test_writer_bounds_reject_oversize_before_encoding(): void
    {
        $writer = app(ReportExportWriters::class);
        $row = ['pic','PIC','id','Normal','task_due','Indicator',1,''];
        foreach ([
            $this->sample(array_fill(0, ReportExportDocument::MAX_ROWS + 1, $row)),
            $this->sample([['pic','PIC','id',str_repeat('a', ReportExportDocument::MAX_TEXT_BYTES + 1),'task_due','Indicator',1,'']]),
        ] as $doc) {
            try {
                $writer->encode($doc, 'pdf');
                $this->fail('Oversized export accepted.');
            } catch (HttpException $e) {
                $this->assertSame(422, $e->getStatusCode());
            }
        }
    }

    public function test_snapshot_queries_readonly_and_nested_transaction_rejected(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->document();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertSame(0, DB::connection()->transactionLevel());
        $this->assertLessThanOrEqual(100, count($queries));
        foreach ($queries as $query) {
            $this->assertMatchesRegularExpression('/^\s*(select|with)\b/i', $query['query']);
        }
        DB::beginTransaction();
        try {
            app(ReportSnapshot::class)->capture(fn () => []);
            $this->fail('Nested snapshot allowed.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        } finally {
            DB::rollBack();
        }
    }

    public function test_authorization_is_fresh_after_snapshot_commits(): void
    {
        $m = $this->activate();
        // Simulate revocation after the read snapshot, before document return.
        Event::listen(TransactionCommitted::class, function () use ($m) {
            DB::table('tenant_memberships')->where('id', $m->id)->update(['status' => 'inactive']);
        });
        $this->expectException(AuthorizationException::class);
        $this->document();
    }

    public function test_download_uses_authenticated_locale_not_request_locale(): void
    {
        $f = $this->fixture();
        app(UserPreferences::class)->save('global', ['locale' => 'id'], 0);
        $scope = $this->scope('', 'inventory');
        $response = $this->post($this->url($f['tenant']), [
            'scope' => $scope['token'], 'format' => 'csv', 'locale' => 'en',
        ])->assertOk();
        $rows = $this->csvRows($response->getContent());
        $this->assertSame('Kode bagian', $rows[0][0]);
    }

    public function test_profile_command_requires_acknowledgement_and_can_explain_sqlite(): void
    {
        $f = $this->fixture();
        $this->approved($f);
        $this->assertSame(1, Artisan::call('inspectra:profile-reports'));
        $this->assertSame(0, Artisan::call('inspectra:profile-reports', [
            '--tenant' => $f['tenant'], '--user' => (string) $f['owner']->user_id,
            '--from' => '2026-12-01', '--to' => '2026-12-13',
            '--confirm-test-data' => true, '--explain' => true,
        ]));
        $output = Artisan::output();
        $this->assertStringContainsString('Driver: sqlite', $output);
        $this->assertStringContainsString('Aggregate query', $output);
    }

    public function test_dashboard_has_native_post_export_form_for_manager(): void
    {
        $f = $this->fixture();
        $this->get('/app/'.$f['tenant'].'/kpi-dashboard')->assertOk()
            ->assertSee(__('inspectra-ui.exp_title'))
            ->assertSee(__('inspectra-ui.exp_xlsx'))
            ->assertSee($this->url($f['tenant']))
            ->assertSee('name="scope"', false)
            ->assertSee('method="POST"', false);
    }
}
