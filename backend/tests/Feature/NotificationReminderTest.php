<?php

namespace Tests\Feature;

use App\Models\{Tenant, TenantMembership, User};
use App\Services\Notifications\{ReminderInbox, ReminderDelivery};
use App\Services\Saas\{PlanCatalog, SaasRegistry, SubscriptionPolicy, TenantSubscriptionCatalog};
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Artisan, DB, Mail};
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class NotificationReminderTest extends TestCase
{
    private const START = '2026-12-01 00:00:00';
    private const END = '2027-01-01 00:00:00';
    private const GRACE = '2027-01-08 00:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || !empty(config('database.connections.sqlite.url'))
            || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Unsafe testing database.');
        }
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force' => true]) !== 0) throw new \RuntimeException(Artisan::output());
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-13 00:00:00', 'UTC'));
        config(['inspectra-notifications.generate'=>true, 'inspectra-notifications.escalation'=>false, 'inspectra-notifications.email'=>false, 'inspectra-commercial.enforce'=>false, 'inspectra-commercial.quota_enforce'=>false]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($u);
        return $u;
    }

    private function catalog(): TenantSubscriptionCatalog { return app(TenantSubscriptionCatalog::class); }
    private function policy(): SubscriptionPolicy { return app(SubscriptionPolicy::class); }

    private function published(string $slug = 'test-plan', string $interval = 'monthly', int $limit = 10, bool $allFeatures = false, array $countLimits = []): array
    {
        $p = app(PlanCatalog::class);
        $v = $p->create($slug, 'Test plan', 'Create');
        $d = app(SaasRegistry::class)->editor($v['settings']);
        $d['billing_interval'] = $interval;
        $d['price_minor'] = $interval === 'trial' ? 0 : 1000;
        foreach ($d['features'] as &$f) {
            $f['enabled'] = $allFeatures || in_array($f['key'], ['dashboard.basic', 'dashboard.advanced', 'reports.pdf'], true);
        }
        unset($f);
        foreach ($d['quotas'] as &$q) {
            if ($q['key'] === 'users.max') $q['limit'] = $limit;
            if (array_key_exists($q['key'], $countLimits)) {
                $q['mode'] = $countLimits[$q['key']] === null ? 'unlimited' : 'limited';
                $q['limit'] = $countLimits[$q['key']];
            }
        }
        unset($q);
        $v = $p->save($v['plan_id'], $v['id'], $v['edit_revision'], $d, 'Save');
        return $p->publish($v['plan_id'], $v['id'], $v['edit_revision'], 'Publish');
    }

    private function assign(string $id, int $version, string $start = self::START, string $end = self::END, string $grace = self::GRACE): array
    {
        $p = $this->catalog()->previewAssignment($id, $version, $start, $end, $grace);
        return $this->catalog()->assign($id, $version, $start, $end, $grace, 'Legacy mapping', $p['assignment']);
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

    private function trial(string $end = '2026-12-15 00:00:00'): TenantMembership
    {
        $this->admin();
        $tenant = Tenant::factory()->create();
        $v = $this->published('trial-notify', 'trial', 10, true);
        $this->assign($tenant->id, $v['id'], self::START, $end, $end);
        return $this->activate('owner', $tenant->id);
    }

    private function mappedOperations(array $fixture, bool $features = true): void
    {
        $this->admin();
        $v = $this->published('notify-operations', 'monthly', 10, $features);
        $this->assign($fixture['tenant'], $v['id']);
        $this->actingAs($fixture['inspector']->user);
        app(TenantContext::class)->activate($fixture['inspector']->user, $fixture['tenant']);
    }

    private function generate(): void
    {
        $this->assertSame(0, Artisan::call('inspectra:notifications:generate'), Artisan::output());
    }

    private function reminder(): object
    {
        return DB::table('tenant_notifications')->first();
    }

    private function at(string $time): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($time, 'UTC'));
    }

    public function test_generation_and_delivery_disabled_have_no_side_effects(): void
    {
        $this->trial();
        config(['inspectra-notifications.generate'=>false]);
        $this->generate();
        $this->assertSame(0, Artisan::call('inspectra:notifications:deliver'));
        $this->assertDatabaseCount('tenant_notifications', 0);
    }

    public function test_trial_reminder_is_deduplicated_and_owner_only(): void
    {
        $owner = $this->trial();
        TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id, 'role'=>'admin']);
        $this->activate('owner'); // unrelated, unmapped tenant
        $this->generate();
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 1);
        $this->assertDatabaseHas('tenant_notifications', ['tenant_id'=>$owner->tenant_id, 'user_id'=>$owner->user_id,
            'kind'=>'trial_ending', 'due_at'=>'2026-12-15 00:00:00', 'mail_state'=>'disabled']);
    }

    public function test_trial_three_day_boundary(): void
    {
        $this->trial('2026-12-16 00:00:01');
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 0);
        $this->at('2026-12-13 00:00:01');
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 1);
    }

    public function test_expiry_reminder_remains_readable_and_old_reminder_is_hidden(): void
    {
        $this->trial();
        $this->generate();
        $this->at('2026-12-15 00:00:00');
        $this->generate();
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 2);
        $inbox = app(ReminderInbox::class);
        $rows = $inbox->listing();
        $this->assertCount(1, $rows);
        $this->assertSame('trial_expired', $rows[0]->kind);
        $inbox->markRead($rows[0]->id);
        $this->assertNotNull($inbox->listing()[0]->read_at);
        $this->at('2026-12-15 00:05:00');
        $inbox->markRead($rows[0]->id);
        $this->assertSame('2026-12-15 00:00:00', $inbox->listing()[0]->read_at);
    }

    public function test_other_member_cannot_read_or_modify_owner_reminder(): void
    {
        $owner = $this->trial();
        $this->generate();
        $id = $this->reminder()->id;
        $this->activate('viewer', $owner->tenant_id);
        $inbox = app(ReminderInbox::class);
        $this->assertSame([], $inbox->listing());
        try {
            $inbox->markRead($id);
            $this->fail('Cross-user notification write permitted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $this->assertNull($this->reminder()->read_at);
    }

    public function test_cross_tenant_same_user_cannot_mark_notification(): void
    {
        $owner = $this->trial();
        $this->generate();
        $id = $this->reminder()->id;
        $this->admin();
        $other = Tenant::factory()->create();
        $v = $this->published('other-notify', 'monthly', 10, true);
        $this->assign($other->id, $v['id']);
        TenantMembership::factory()->create(['tenant_id'=>$other->id,'user_id'=>$owner->user_id,'role'=>'owner']);
        $this->actingAs($owner->user);
        app(TenantContext::class)->activate($owner->user, $other->id);
        $inbox = app(ReminderInbox::class);
        $this->assertSame([], $inbox->listing());
        try {
            $inbox->markRead($id);
            $this->fail('Cross-tenant notification write permitted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $this->assertNull($this->reminder()->read_at);
    }

    public function test_inactive_membership_cannot_access_inbox(): void
    {
        $owner = $this->trial();
        $this->generate();
        DB::table('tenant_memberships')->where('id', $owner->id)->update(['status'=>'inactive']);
        $this->assertFalse(app(ReminderInbox::class)->canAccess());
        $this->expectException(HttpException::class);
        app(ReminderInbox::class)->listing();
    }

    public function test_pending_trial_verification_is_not_a_recipient(): void
    {
        $owner = $this->trial();
        $owner->user->forceFill(['email_verified_at'=>null,'trial_verification_required'=>true])->save();
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 0);
    }

    public function test_unverified_legacy_member_gets_inbox_but_not_mail(): void
    {
        $owner = $this->trial();
        $owner->user->forceFill(['email_verified_at'=>null])->save();
        config(['inspectra-notifications.email'=>true]);
        $this->generate();
        $this->assertSame('disabled', $this->reminder()->mail_state);
        $this->assertCount(1, app(ReminderInbox::class)->listing());
    }

    public function test_verified_owner_email_delivered_once_with_array_transport(): void
    {
        $this->trial();
        config(['inspectra-notifications.email'=>true, 'mail.default'=>'array']);
        $this->generate();
        $this->assertSame('pending', $this->reminder()->mail_state);
        $this->assertSame(0, Artisan::call('inspectra:notifications:deliver'));
        $this->assertSame('sent', $this->reminder()->mail_state);
        $this->assertSame(1, (int) $this->reminder()->mail_attempts);
        $this->assertNotNull($this->reminder()->mail_sent_at);
        $this->assertSame(0, Artisan::call('inspectra:notifications:deliver'));
        $this->assertSame(1, (int) $this->reminder()->mail_attempts);
    }

    public function test_transport_failure_retries_then_stops_at_four_attempts(): void
    {
        $this->trial();
        config(['inspectra-notifications.email'=>true]);
        $this->generate();
        $row = $this->reminder();
        Mail::shouldReceive('raw')->times(4)->andThrow(new \RuntimeException('Sensitive transport failure'));
        $delivery = app(ReminderDelivery::class);
        $this->assertSame('retry', $delivery->deliver($row->tenant_id, $row->id));
        $this->assertSame('2026-12-13 00:05:00', $this->reminder()->mail_next_at);
        $this->assertSame('skipped', $delivery->deliver($row->tenant_id, $row->id));
        $this->at('2026-12-13 00:05:00');
        $this->assertSame('retry', $delivery->deliver($row->tenant_id, $row->id));
        $this->at('2026-12-13 00:20:00');
        $this->assertSame('retry', $delivery->deliver($row->tenant_id, $row->id));
        $this->at('2026-12-13 01:20:00');
        $this->assertSame('failed', $delivery->deliver($row->tenant_id, $row->id));
        $this->assertSame(4, (int) $this->reminder()->mail_attempts);
        $this->assertNull($this->reminder()->mail_next_at);
        $this->assertSame('skipped', $delivery->deliver($row->tenant_id, $row->id));
    }

    public function test_revoked_recipient_cancels_pending_mail(): void
    {
        $owner = $this->trial();
        config(['inspectra-notifications.email'=>true]);
        $this->generate();
        DB::table('tenant_memberships')->where('id', $owner->id)->update(['status'=>'inactive']);
        Mail::shouldReceive('raw')->never();
        $this->assertSame(0, Artisan::call('inspectra:notifications:deliver'));
        $this->assertSame('cancelled', $this->reminder()->mail_state);
    }

    public function test_operational_reminders_scope_current_assignee_and_status(): void
    {
        config(['inspectra-workflow.legacy_test'=>true]);
        $f = $this->fixture();
        $this->mappedOperations($f);
        $task = $this->task($f, '2026-12-12 00:00:00');
        $this->task($f, '2026-12-13 00:00:00'); // exactly due, not overdue
        $this->task($f, '2026-12-11 00:00:00', 'cancelled');
        $this->task($f, '2026-12-10 00:00:00', 'completed');
        $this->generate();
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 1);
        $this->assertDatabaseHas('tenant_notifications', ['kind'=>'inspection_overdue','subject_id'=>$task,'user_id'=>$f['inspector']->user_id]);
        $inbox = app(ReminderInbox::class);
        $this->assertCount(1, $inbox->listing());
        $new = TenantMembership::factory()->create(['tenant_id'=>$f['tenant'],'role'=>'inspector']);
        DB::table('inspection_tasks')->where('id',$task)->update(['assigned_user_id'=>$new->user_id]);
        $this->assertSame([], $inbox->listing());
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 2);
        $this->actingAs($new->user);
        app(TenantContext::class)->activate($new->user, $f['tenant']);
        $this->assertCount(1, $inbox->listing());
    }

    public function test_sla_extension_hides_stale_deadline_and_new_deadline_can_notify(): void
    {
        config(['inspectra-workflow.legacy_test'=>true]);
        $f = $this->fixture();
        $this->mappedOperations($f);
        $finding = $this->finding($f, $this->approved($f), 'high');
        $order = $this->order($f);
        $item = $this->item($f, $order, $finding);
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 1);
        $this->assertDatabaseHas('tenant_notifications', ['kind'=>'work_order_overdue','subject_id'=>$item]);
        $this->assertCount(1, app(ReminderInbox::class)->listing());
        DB::table('work_order_items')->where('id',$item)->update(['due_at'=>'2026-12-14 00:00:00']);
        $this->assertSame([], app(ReminderInbox::class)->listing());
        $this->at('2026-12-14 00:00:01');
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 2);
        $this->assertCount(1, app(ReminderInbox::class)->listing());
        DB::table('work_order_items')->where('id',$item)->update(['status'=>'remediated','remediated_at'=>'2026-12-14 00:00:01']);
        $this->assertSame([], app(ReminderInbox::class)->listing());
    }

    public function test_unentitled_operational_feature_has_no_notification_even_in_preview(): void
    {
        $f = $this->fixture();
        $this->mappedOperations($f, false);
        $this->task($f, '2026-12-12 00:00:00');
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications', 0);
    }

    public function test_notifications_page_loads_for_mapped_owner(): void
    {
        $owner = $this->trial();
        $this->generate();
        $this->get('/app/'.$owner->tenant_id.'/notifications')->assertOk()->assertSee(__('inspectra-ui.reminder_trial_ending'));
    }
    public function test_status_detects_invalid_outbox_state(): void
    {
        $this->trial();
        $this->generate();
        $this->assertSame(0, Artisan::call('inspectra:notifications:status'));
        DB::table('tenant_notifications')->update(['mail_state'=>'sent']);
        $this->assertSame(1, Artisan::call('inspectra:notifications:status'));
        $this->assertStringContainsString('Invalid outbox rows: 1', Artisan::output());
    }
    public function test_escalation_is_once_to_current_managers_after_24_hours(): void
    {
        $f=$this->fixture();$this->mappedOperations($f);
        $supervisor=TenantMembership::factory()->create(['tenant_id'=>$f['tenant'],'role'=>'supervisor']);
        TenantMembership::factory()->create(['tenant_id'=>$f['tenant'],'role'=>'viewer']);
        config(['inspectra-notifications.escalation'=>true]);
        $task=$this->task($f,'2026-12-12 00:00:00');
        $this->task($f,'2026-12-12 00:00:01');
        $this->generate();$this->generate();
        $this->assertSame(2,DB::table('tenant_notifications')->where('kind','inspection_escalated')->count());
        $this->assertDatabaseHas('tenant_notifications',['kind'=>'inspection_escalated','subject_id'=>$task,'user_id'=>$supervisor->user_id]);
        $this->assertDatabaseHas('tenant_notifications',['kind'=>'inspection_escalated','subject_id'=>$task,'user_id'=>$f['owner']->user_id]);
        $this->assertDatabaseMissing('tenant_notifications',['kind'=>'inspection_escalated','user_id'=>$f['inspector']->user_id]);
        $this->actingAs($supervisor->user);app(TenantContext::class)->activate($supervisor->user,$f['tenant']);
        $this->assertCount(1,app(ReminderInbox::class)->listing());
        DB::table('tenant_memberships')->where('id',$supervisor->id)->update(['role'=>'viewer']);
        $this->assertSame([],app(ReminderInbox::class)->listing());
    }

    public function test_unassigned_overdue_task_escalates_only_to_manager(): void
    {
        $f=$this->fixture();$this->mappedOperations($f);
        config(['inspectra-notifications.escalation'=>true]);
        $task=$this->task($f,'2026-12-11 00:00:00');
        DB::table('inspection_tasks')->where('id',$task)->update(['assigned_user_id'=>null]);
        $this->generate();
        $this->assertDatabaseCount('tenant_notifications',1);
        $this->assertDatabaseHas('tenant_notifications',['kind'=>'inspection_escalated','user_id'=>$f['owner']->user_id]);
    }

    public function test_work_order_escalation_is_ineligible_after_remediation(): void
    {
        config(['inspectra-workflow.legacy_test'=>true]);
        $f=$this->fixture();$this->mappedOperations($f);
        config(['inspectra-notifications.escalation'=>true]);
        $finding=$this->finding($f,$this->approved($f),'high');
        $order=$this->order($f);
        $item=$this->item($f,$order,$finding,['due_at'=>'2026-12-11 12:00:00']);
        $this->generate();
        $this->assertDatabaseHas('tenant_notifications',['kind'=>'work_order_escalated','subject_id'=>$item,'user_id'=>$f['owner']->user_id]);
        $this->actingAs($f['owner']->user);app(TenantContext::class)->activate($f['owner']->user,$f['tenant']);
        $this->assertCount(1,app(ReminderInbox::class)->listing());
        DB::table('work_order_items')->where('id',$item)->update(['status'=>'remediated','remediated_at'=>'2026-12-13 00:00:00']);
        $this->assertSame([],app(ReminderInbox::class)->listing());
    }

    public function test_cursor_pages_do_not_repeat_rows(): void
    {
        $f=$this->fixture();$this->mappedOperations($f);
        for ($i=1;$i<=5;$i++) $this->task($f,sprintf('2026-12-12 00:%02d:00',$i));
        $this->generate();
        $inbox=app(ReminderInbox::class);$one=$inbox->page(null,2);$two=$inbox->page($one['next'],2);$three=$inbox->page($two['next'],2);
        $this->assertCount(2,$one['items']);$this->assertCount(2,$two['items']);$this->assertCount(1,$three['items']);
        $this->assertNull($three['next']);
        $ids=array_column(array_merge($one['items'],$two['items'],$three['items']),'id');
        $this->assertCount(5,array_unique($ids));
    }

    public function test_failed_reminder_can_be_explicitly_requeued_once(): void
    {
        $this->trial();config(['inspectra-notifications.email'=>true]);
        $this->generate();$row=$this->reminder();
        DB::table('tenant_notifications')->where('id',$row->id)->update(['mail_state'=>'failed','mail_attempts'=>4,'mail_next_at'=>null]);
        $this->assertSame(2,Artisan::call('inspectra:notifications:recover',['id'=>$row->id]));
        $this->assertSame(0,Artisan::call('inspectra:notifications:recover',['id'=>$row->id,'--confirm'=>true]));
        $this->assertSame('pending',$this->reminder()->mail_state);$this->assertSame(0,(int)$this->reminder()->mail_attempts);
        $this->assertNotNull($this->reminder()->mail_requeued_at);
        DB::table('tenant_notifications')->where('id',$row->id)->update(['mail_state'=>'failed','mail_attempts'=>4,'mail_next_at'=>null]);
        $this->assertSame(1,Artisan::call('inspectra:notifications:recover',['id'=>$row->id,'--confirm'=>true]));
    }

    public function test_recovery_denies_resolved_reminder(): void
    {
        $this->trial();config(['inspectra-notifications.email'=>true]);
        $this->generate();$row=$this->reminder();
        DB::table('tenant_notifications')->where('id',$row->id)->update(['mail_state'=>'failed','mail_attempts'=>4,'mail_next_at'=>null]);
        $this->at('2026-12-15 00:00:00');
        $this->assertSame(1,Artisan::call('inspectra:notifications:recover',['id'=>$row->id,'--confirm'=>true]));
        $this->assertSame('failed',$this->reminder()->mail_state);
    }

    public function test_retired_work_order_reminders_are_not_generated_or_visible(): void
    {
        $f=$this->fixture();
        $this->mappedOperations($f);
        $finding=$this->finding($f,$this->approved($f),'high');
        $item=$this->item($f,$this->order($f),$finding);
        $this->generate();
        $this->assertDatabaseMissing('tenant_notifications',['subject_id'=>$item]);
        config(['inspectra-workflow.legacy_test'=>true]);
        $this->generate();
        $this->assertDatabaseHas('tenant_notifications',['kind'=>'work_order_overdue','subject_id'=>$item]);
        config(['inspectra-workflow.legacy_test'=>false]);
        $this->assertSame([],app(ReminderInbox::class)->listing());
    }
}
