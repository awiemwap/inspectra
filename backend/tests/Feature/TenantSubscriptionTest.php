<?php

namespace Tests\Feature;

use App\Filament\Pages\TenantSubscriptions;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Saas\CommercialRules;
use App\Services\Saas\PlanCatalog;
use App\Services\Saas\SaasRegistry;
use App\Services\Saas\SubscriptionPolicy;
use App\Services\Saas\TenantSubscriptionCatalog;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantPermissions;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class TenantSubscriptionTest extends TestCase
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

    private function mapped(string $interval = 'monthly', int $limit = 10): array
    {
        $this->admin();
        $tenant = Tenant::factory()->create();
        $v = $this->published('test-plan', $interval, $limit);
        $s = $this->assign($tenant->id, $v['id']);
        return [$tenant, $v, $s];
    }

    private function invalid(callable $fn, string $key): void
    {
        try { $fn(); $this->fail('Accepted invalid action.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey($key, $e->errors()); }
    }

    private function denied(callable $fn, int $status = 403): void
    {
        try { $fn(); $this->fail('Accepted forbidden action.'); }
        catch (HttpException $e) { $this->assertSame($status, $e->getStatusCode()); }
    }

    private function grant(Tenant $t, string $kind, string $key, string $mode, mixed $amount = null, string $start = self::START, string $end = self::END, int $revision = 0): array
    {
        return $this->catalog()->createGrant($t->id, $revision, $kind, $key, $mode, $amount, $start, $end, 'Test grant');
    }

    public function test_additive_schema_empty_and_unmapped_is_not_audit_failure(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $this->assertDatabaseCount('tenant_subscriptions', 0);
        $this->assertDatabaseCount('tenant_commercial_grants', 0);
        $this->assertSame('unmapped', $this->policy()->forAdmin($t->id)['state']);
        $this->assertSame(0, Artisan::call('inspectra:audit-saas-subscriptions'));
        $this->assertStringContainsString('Unmapped: 1; Errors: 0', Artisan::output());
    }

    public function test_preview_never_writes_and_confirmation_creates_one_pinned_row_and_event(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $v = $this->published();
        $preview = $this->catalog()->previewAssignment($t->id, $v['id'], self::START, self::END, self::GRACE);
        $this->assertDatabaseCount('tenant_subscriptions', 0);
        $this->assertDatabaseCount('tenant_subscription_events', 0);
        $s = $this->catalog()->assign($t->id, $v['id'], self::START, self::END, self::GRACE, 'Legacy', $preview['assignment']);
        $this->assertSame('legacy_assignment', $s['source']);
        $this->assertSame($v['id'], $s['plan_version_id']);
        $this->assertDatabaseCount('tenant_subscription_events', 1);
    }

    public function test_changed_mapping_after_preview_rejected(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $v = $this->published();
        $p = $this->catalog()->previewAssignment($t->id, $v['id'], self::START, self::END, self::GRACE);
        $this->invalid(fn () => $this->catalog()->assign($t->id, $v['id'], self::START, self::END, '2027-01-09 00:00:00', 'Changed', $p['assignment']), 'subscription');
        $this->assertDatabaseCount('tenant_subscriptions', 0);
    }

    public function test_duplicate_assignment_rejected(): void
    {
        [$t, $v] = $this->mapped();
        $this->invalid(fn () => $this->assign($t->id, $v['id']), 'subscription');
        $this->assertDatabaseCount('tenant_subscriptions', 1);
    }

    public function test_draft_and_unknown_version_rejected(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $draft = app(PlanCatalog::class)->create('draft-plan', 'Draft', 'Draft');
        foreach ([$draft['id'], 999999] as $id) $this->invalid(fn () => $this->assign($t->id, $id), 'versionId');
        $this->assertDatabaseCount('tenant_subscriptions', 0);
    }

    public function test_suspended_tenant_cannot_be_mapped(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        DB::table('tenants')->where('id', $t->id)->update(['status' => 'suspended']);
        $v = $this->published();
        $this->invalid(fn () => $this->assign($t->id, $v['id']), 'subscription');
    }

    public function test_utc_dates_are_strict_and_grace_must_not_precede_end(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $v = $this->published();
        foreach (['2026-02-30 00:00:00', '2026-12-01T00:00:00+07:00', '2026-12-01 25:00:00', self::END] as $date) {
            $this->invalid(fn () => $this->assign($t->id, $v['id'], $date), 'dates');
        }
        $this->invalid(fn () => $this->assign($t->id, $v['id'], self::START, self::END, self::START), 'dates');
    }

    public function test_active_lifecycle_half_open_utc_boundaries_without_mutation(): void
    {
        [$t] = $this->mapped();
        foreach (['2026-11-30 23:59:59'=>'pending', self::START=>'active', '2026-12-31 23:59:59'=>'active', self::END=>'grace_period', self::GRACE=>'read_only'] as $at => $state) {
            CarbonImmutable::setTestNow(CarbonImmutable::parse($at, 'UTC'));
            $this->assertSame($state, $this->policy()->forAdmin($t->id)['state']);
        }
        $this->assertDatabaseHas('tenant_subscriptions', ['tenant_id'=>$t->id,'state'=>'active','revision'=>0]);
        $this->assertDatabaseCount('tenant_subscription_events', 1);
    }

    public function test_trial_state_and_grace_equal_end(): void
    {
        [$t] = $this->mapped('trial');
        $this->assertSame('trial', $this->policy()->forAdmin($t->id)['state']);
        $this->assertSame('read_only', CommercialRules::state('active', ['state'=>'trial','base_state'=>'trial','starts_at'=>self::START,'ends_at'=>self::END,'grace_ends_at'=>self::END], self::END));
    }

    public function test_read_only_allows_entitled_reads_exports_but_not_writes(): void
    {
        [$t] = $this->mapped();
        CarbonImmutable::setTestNow(CarbonImmutable::parse(self::GRACE, 'UTC'));
        $p = $this->policy()->forAdmin($t->id);
        $this->assertTrue($this->policy()->allows($p, 'reports.pdf', 'export'));
        $this->assertFalse($this->policy()->allows($p, 'reports.csv', 'export'));
        $this->assertFalse($this->policy()->allows($p, 'dashboard.basic', 'write'));
        $this->assertFalse($this->policy()->allows($p, 'unknown.feature', 'read'));
        $this->assertFalse($this->policy()->allows($p, 'dashboard.basic', 'unknown'));
    }

    public function test_administrative_block_overrides_plan(): void
    {
        [$t] = $this->mapped();
        DB::table('tenants')->where('id', $t->id)->update(['status'=>'inactive']);
        $p = $this->policy()->forAdmin($t->id);
        $this->assertSame('administratively_blocked', $p['state']);
        $this->assertFalse($this->policy()->allows($p, 'dashboard.basic', 'read'));
    }

    public function test_suspend_resume_preserves_period_and_expiry(): void
    {
        [$t] = $this->mapped();
        $this->catalog()->transition($t->id, 0, 'suspend', 'Pause');
        $this->assertSame('suspended', $this->policy()->forAdmin($t->id)['state']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse(self::GRACE, 'UTC'));
        $s = $this->catalog()->transition($t->id, 1, 'resume', 'Resume');
        $this->assertSame(self::END, $s['ends_at']);
        $this->assertSame('read_only', $this->policy()->forAdmin($t->id)['state']);
    }

    public function test_archive_requires_expiry_or_suspension_and_is_terminal(): void
    {
        [$t] = $this->mapped();
        $this->invalid(fn () => $this->catalog()->transition($t->id, 0, 'archive', 'Premature'), 'subscription');
        $this->catalog()->transition($t->id, 0, 'suspend', 'Pause');
        $this->catalog()->transition($t->id, 1, 'archive', 'Archive');
        $this->assertSame('archived', $this->policy()->forAdmin($t->id)['state']);
        $this->invalid(fn () => $this->catalog()->transition($t->id, 2, 'resume', 'Restore'), 'subscription');
        $this->assertDatabaseCount('tenant_subscription_events', 3);
    }

    public function test_extension_monotonic_and_stale_revision_rejected(): void
    {
        [$t] = $this->mapped();
        $this->invalid(fn () => $this->catalog()->transition($t->id, 0, 'extend', 'Reduce', ['ends_at'=>self::START,'grace_ends_at'=>self::GRACE]), 'dates');
        $s = $this->catalog()->transition($t->id, 0, 'extend', 'Extend', ['ends_at'=>'2027-01-10 00:00:00','grace_ends_at'=>'2027-01-17 00:00:00']);
        $this->assertSame(1, $s['revision']);
        $this->invalid(fn () => $this->catalog()->transition($t->id, 0, 'suspend', 'Old form'), 'subscription');
    }

    public function test_new_publication_does_not_repoint_existing_subscription(): void
    {
        [$t, $v] = $this->mapped();
        $p = app(PlanCatalog::class);
        $next = $p->clonePublished($v['plan_id'], $v['id'], 'New version');
        $p->publish($next['plan_id'], $next['id'], $next['edit_revision'], 'Publish');
        $this->assertSame($v['id'], $this->policy()->forAdmin($t->id)['subscription']['plan_version_id']);
    }

    public function test_explicit_switch_preserves_period_and_rejects_trial_conversion(): void
    {
        [$t] = $this->mapped();
        $trial = $this->published('trial', 'trial');
        $this->invalid(fn () => $this->catalog()->transition($t->id,0,'switch','Not payment',['version_id'=>$trial['id']]), 'versionId');
        $new = $this->published('new-version', 'yearly');
        $s = $this->catalog()->transition($t->id,0,'switch','Approved mapping',['version_id'=>$new['id']]);
        $this->assertSame($new['id'], $s['plan_version_id']);
        $this->assertSame(self::END, $s['ends_at']);
        $this->assertSame('legacy_assignment', $s['source']);
    }

    public function test_grant_time_window_and_revocation(): void
    {
        [$t] = $this->mapped();
        $g = $this->grant($t,'feature_addon','reports.csv','enable',null,'2026-12-14 00:00:00','2026-12-16 00:00:00');
        $this->assertFalse($this->policy()->forAdmin($t->id)['features']['reports.csv']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 00:00:00','UTC'));
        $this->assertTrue($this->policy()->forAdmin($t->id)['features']['reports.csv']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 00:00:00','UTC'));
        $this->assertFalse($this->policy()->forAdmin($t->id)['features']['reports.csv']);
        $this->catalog()->revokeGrant($t->id,$g['id'],'Revoke');
        $this->assertDatabaseCount('tenant_commercial_grant_events',2);
        $this->invalid(fn () => $this->catalog()->revokeGrant($t->id,$g['id'],'Again'),'grant');
    }

    public function test_feature_override_beats_addon_and_dependencies_disable_transitively(): void
    {
        [$t] = $this->mapped();
        $this->grant($t,'feature_addon','dashboard.basic','enable');
        $this->grant($t,'feature_override','dashboard.basic','deny');
        $p = $this->policy()->forAdmin($t->id);
        $this->assertFalse($p['features']['dashboard.basic']);
        $this->assertFalse($p['features']['dashboard.advanced']);
        $this->assertFalse($p['features']['reports.pdf']);
    }

    public function test_quota_addons_stack_and_absolute_override_wins(): void
    {
        [$t] = $this->mapped();
        $this->grant($t,'quota_addon','users.max','increase',3);
        $this->grant($t,'quota_addon','users.max','increase',4);
        $this->assertSame(17,$this->policy()->forAdmin($t->id)['quotas']['users.max']['limit']);
        $g = $this->grant($t,'quota_override','users.max','limited',2);
        $this->assertSame(2,$this->policy()->forAdmin($t->id)['quotas']['users.max']['limit']);
        $this->catalog()->revokeGrant($t->id,$g['id'],'Undo');
        $this->assertSame(17,$this->policy()->forAdmin($t->id)['quotas']['users.max']['limit']);
    }

    public function test_unlimited_is_explicit_and_grant_addon_cannot_reduce_it(): void
    {
        [$t] = $this->mapped();
        $this->grant($t,'quota_override','users.max','unlimited');
        $this->grant($t,'quota_addon','users.max','increase',5);
        $this->assertSame(['mode'=>'unlimited','limit'=>null],$this->policy()->forAdmin($t->id)['quotas']['users.max']);
    }

    public function test_overlapping_overrides_rejected_but_adjacent_allowed(): void
    {
        [$t] = $this->mapped();
        $this->grant($t,'feature_override','reports.csv','allow',null,self::START,'2026-12-20 00:00:00');
        $this->invalid(fn () => $this->grant($t,'feature_override','reports.csv','deny'), 'grant');
        $this->grant($t,'feature_override','reports.csv','deny',null,'2026-12-20 00:00:00',self::END);
        $this->assertDatabaseCount('tenant_commercial_grants',2);
    }

    public function test_invalid_grants_and_noninteger_amounts_rejected(): void
    {
        [$t] = $this->mapped();
        $this->invalid(fn () => $this->grant($t,'feature_override','unknown.key','allow'), 'grant');
        $this->invalid(fn () => $this->grant($t,'feature_addon','reports.csv','deny'), 'grant');
        $this->invalid(fn () => $this->grant($t,'quota_addon','users.max','increase','0'), 'amount');
        $this->invalid(fn () => $this->grant($t,'quota_addon','users.max','increase','1.5'), 'amount');
        $this->invalid(fn () => $this->grant($t,'quota_override','users.max','unlimited',1), 'amount');
        $this->assertDatabaseCount('tenant_commercial_grants',0);
    }

    public function test_future_quota_overflow_rejected_atomically(): void
    {
        [$t] = $this->mapped('monthly', SaasRegistry::MAX_LIMIT - 1);
        $this->invalid(fn () => $this->grant($t,'quota_addon','users.max','increase',2,'2026-12-20 00:00:00',self::END), 'amount');
        $this->assertDatabaseCount('tenant_commercial_grants',0);
        $this->assertDatabaseCount('tenant_commercial_grant_events',0);
    }

    public function test_grants_never_override_lifecycle_or_leak_to_other_tenant(): void
    {
        [$t,$v] = $this->mapped();
        $b = Tenant::factory()->create();
        $this->assign($b->id,$v['id']);
        $g = $this->grant($t,'feature_addon','reports.csv','enable');
        $this->catalog()->transition($t->id,0,'suspend','Pause');
        $this->assertFalse($this->policy()->allows($this->policy()->forAdmin($t->id),'reports.csv','read'));
        $this->assertFalse($this->policy()->forAdmin($b->id)['features']['reports.csv']);
        $this->denied(fn () => $this->catalog()->revokeGrant($b->id,$g['id'],'Cross tenant'),404);
    }

    public function test_non_platform_owner_denied_and_existing_roles_unchanged(): void
    {
        [$t] = $this->mapped();
        $m = TenantMembership::factory()->create(['tenant_id'=>$t->id,'role'=>'owner']);
        $this->actingAs($m->user);
        app(TenantContext::class)->activate($m->user,$t->id);
        $this->assertTrue(app(TenantPermissions::class)->allows('assets.manage'));
        $this->denied(fn () => $this->catalog()->inventory('',false,1));
        $this->denied(fn () => $this->policy()->forAdmin($t->id));
        $this->get('/admin/tenant-subscriptions')->assertForbidden();
        $this->assertTrue($this->policy()->forCurrentTenant()['can_manage_billing']);
    }

    public function test_viewer_policy_is_tenant_bound_and_billing_not_granted(): void
    {
        [$t] = $this->mapped();
        $m = TenantMembership::factory()->create(['tenant_id'=>$t->id,'role'=>'viewer']);
        $this->actingAs($m->user);
        app(TenantContext::class)->activate($m->user,$t->id);
        $p = $this->policy()->forCurrentTenant();
        $this->assertTrue($p['can_read']);
        $this->assertFalse($p['can_manage_billing']);
        $this->assertArrayNotHasKey('version',$p);
        $this->assertFalse(app(TenantPermissions::class)->allows('assets.manage'));
        $this->actingAs(User::factory()->create());
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->policy()->forCurrentTenant();
    }

    public function test_fresh_super_admin_revocation_denies_mutation(): void
    {
        [$t] = $this->mapped();
        User::query()->whereKey(auth()->id())->update(['is_super_admin'=>false]);
        $this->denied(fn () => $this->catalog()->transition($t->id,0,'suspend','No longer admin'));
    }

    public function test_database_rejects_cross_tenant_grant_subject(): void
    {
        [$t,, $s] = $this->mapped();
        $b = Tenant::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('tenant_commercial_grants')->insert(['tenant_id'=>$b->id,'subscription_id'=>$s['id'],'kind'=>'feature_addon',
            'registry_key'=>'reports.csv','mode'=>'enable','starts_at'=>self::START,'ends_at'=>self::END]);
    }

    public function test_audit_detects_tampered_subscription_and_policy_fails_closed_for_bad_state(): void
    {
        [$t] = $this->mapped();
        $this->assertSame(0,Artisan::call('inspectra:audit-saas-subscriptions'));
        DB::table('tenant_subscriptions')->where('tenant_id',$t->id)->update(['state'=>'forged']);
        $this->assertSame('invalid',$this->policy()->forAdmin($t->id)['state']);
        $this->assertSame(1,Artisan::call('inspectra:audit-saas-subscriptions'));
    }

    public function test_audit_accepts_grants_transitions_and_detects_missing_event(): void
    {
        [$t] = $this->mapped();
        $g = $this->grant($t,'quota_addon','users.max','increase',2);
        $this->catalog()->transition($t->id,0,'suspend','Pause');
        $this->catalog()->transition($t->id,1,'resume','Resume');
        $this->catalog()->revokeGrant($t->id,$g['id'],'Revoke');
        $this->assertSame(0,Artisan::call('inspectra:audit-saas-subscriptions'));
        DB::table('tenant_commercial_grant_events')->where('grant_id',$g['id'])->where('revision',1)->delete();
        $this->assertSame(1,Artisan::call('inspectra:audit-saas-subscriptions'));
    }

    public function test_assignment_and_audit_are_atomic_on_event_failure(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $v = $this->published();
        DB::unprepared("CREATE TRIGGER reject_subscription_event BEFORE INSERT ON tenant_subscription_events BEGIN SELECT RAISE(ABORT, 'forced test failure'); END");
        try {
            $this->assign($t->id, $v['id']);
            $this->fail('Expected audit insertion failure.');
        } catch (QueryException $e) {
            $this->assertDatabaseCount('tenant_subscriptions', 0);
            $this->assertDatabaseCount('tenant_subscription_events', 0);
        }
    }

    public function test_missing_reason_rejects_assignment_and_grant(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $v = $this->published();
        $p = $this->catalog()->previewAssignment($t->id, $v['id'], self::START, self::END, self::GRACE);
        $this->invalid(fn () => $this->catalog()->assign($t->id, $v['id'], self::START, self::END, self::GRACE, '', $p['assignment']), 'reason');
        $this->assign($t->id, $v['id']);
        $this->invalid(fn () => $this->catalog()->createGrant($t->id,0,'feature_addon','reports.csv','enable',null,self::START,self::END,''), 'reason');
        $this->assertDatabaseCount('tenant_commercial_grants', 0);
    }

    public function test_switch_rejects_future_quota_overflow_and_preserves_original_pin(): void
    {
        [$t, $v] = $this->mapped();
        $this->grant($t,'quota_addon','users.max','increase',2,'2026-12-20 00:00:00',self::END);
        $larger = $this->published('max-plan', 'monthly', SaasRegistry::MAX_LIMIT);
        $this->invalid(fn () => $this->catalog()->transition($t->id,0,'switch','Too much',['version_id'=>$larger['id']]), 'amount');
        $this->assertSame($v['id'], $this->policy()->forAdmin($t->id)['subscription']['plan_version_id']);
        $this->assertDatabaseCount('tenant_subscription_events', 1);
    }

    public function test_admin_page_and_livewire_dry_run_confirm(): void
    {
        $this->admin();
        $t = Tenant::factory()->create();
        $v = $this->published();
        $this->get('/admin/tenant-subscriptions')->assertOk()->assertSee($t->name);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $page = Livewire::test(TenantSubscriptions::class)->call('selectTenant',$t->id)
            ->set('versionId',(string)$v['id'])->set('startsAt',self::START)->set('endsAt',self::END)
            ->set('graceEndsAt',self::GRACE)->set('reason','Legacy mapping')->call('dryRun')->assertHasNoErrors();
        $this->assertDatabaseCount('tenant_subscriptions',0);
        $page->call('confirmAssignment')->assertHasNoErrors()->assertSet('revision',0);
        $this->assertDatabaseCount('tenant_subscriptions',1);
    }
    private function enforcementOwner(bool $allFeatures = false): void
    {
        $this->admin();
        $tenant = Tenant::factory()->create();
        $version = $this->published('coverage-plan', 'monthly', 10, $allFeatures);
        $this->assign($tenant->id, $version['id']);
        $user = User::factory()->create();
        TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'user_id'=>$user->id,'role'=>'owner','status'=>'active']);
        $this->actingAs($user);
        app(TenantContext::class)->activate($user,$tenant->id);
        config(['inspectra-commercial.enforce'=>true]);
    }

    public function test_action_template_denied_without_entitlement(): void
    {
        $this->enforcementOwner();
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(\App\Services\FindingActionTemplates::class)->listing();
    }

    public function test_sla_policy_denied_without_entitlement(): void
    {
        $this->enforcementOwner();
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(\App\Services\WorkOrderSla::class)->policy();
    }

    public function test_entitled_read_only_template_listing_and_write_denial(): void
    {
        $this->enforcementOwner(true);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 00:00:00','UTC'));
        $service = app(\App\Services\FindingActionTemplates::class);
        $this->assertSame([], $service->listing());
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $service->save(null,0,[]);
    }

    public function test_entitled_read_only_work_order_listing_and_write_denial(): void
    {
        $this->enforcementOwner(true);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 00:00:00','UTC'));
        $service = app(\App\Services\GroupedWorkOrders::class);
        $this->assertSame([], $service->listing());
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $service->create([],[]);
    }

    public function test_commercial_gate_denies_unmapped_when_enabled(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create();
        TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'user_id'=>$user->id,'role'=>'owner','status'=>'active']);
        $this->actingAs($user);
        app(TenantContext::class)->activate($user,$tenant->id);
        config(['inspectra-commercial.enforce'=>true]);
        $this->assertFalse(app(TenantPermissions::class)->allows('dashboard.view'));
        $this->assertTrue(app(TenantPermissions::class)->roleAllows('dashboard.view'));
        config(['inspectra-commercial.enforce'=>false]);
        $this->assertTrue(app(TenantPermissions::class)->allows('dashboard.view'));
    }

    public function test_commercial_gate_rechecks_feature_and_expiry(): void
    {
        [$tenant] = $this->mapped();
        $user = User::factory()->create();
        TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'user_id'=>$user->id,'role'=>'owner','status'=>'active']);
        $this->actingAs($user);
        app(TenantContext::class)->activate($user,$tenant->id);
        config(['inspectra-commercial.enforce'=>true]);
        $gate = app(\App\Services\Saas\CommercialGate::class);
        $this->assertTrue($gate->allows('dashboard.advanced','read'));
        $this->assertTrue($gate->allows('reports.pdf','export'));
        $this->assertFalse($gate->allows('reports.xlsx','export'));
        $this->assertFalse($gate->allows('assets.core','write'));
        $this->assertFalse($gate->allows('unknown','read'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 00:00:00','UTC'));
        $this->assertTrue($gate->allows('dashboard.basic','read'));
        $this->assertFalse($gate->allows('dashboard.basic','write'));
    }

    private function quotaFixture(array $limits = [], string $role = 'owner', bool $features = true): array
    {
        config(['inspectra-commercial.quota_enforce' => false]);
        $admin = $this->admin();
        $tenant = Tenant::factory()->create();
        $version = $this->published('quota-'.strtolower((string) \Illuminate\Support\Str::ulid()), 'monthly', 1, $features,
            $limits + ['locations.max'=>1, 'assets.max'=>1, 'templates.max'=>1]);
        $this->assign($tenant->id, $version['id']);
        $member = TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'role'=>$role,'status'=>'active']);
        $this->actingAs($member->user);
        app(TenantContext::class)->activate($member->user, $tenant->id);
        config(['inspectra-commercial.enforce'=>true, 'inspectra-commercial.quota_enforce'=>true]);
        return [$tenant, $admin, $member];
    }

    private function quotaSite(string $code): \App\Models\Site
    {
        return \App\Models\Site::create(['code'=>$code,'name'=>$code]);
    }

    private function quotaParents(): array
    {
        $data = ['code'=>'PARENT','name'=>'Parent'];
        $site = $this->quotaSite('SITE');
        $building = \App\Models\Building::create($data + ['site_id'=>$site->id]);
        $floor = \App\Models\Floor::create($data + ['building_id'=>$building->id]);
        $area = \App\Models\Area::create($data + ['floor_id'=>$floor->id]);
        $category = \App\Models\AssetCategory::create($data);
        $type = \App\Models\AssetType::create($data + ['asset_category_id'=>$category->id]);
        return ['area_id'=>$area->id,'asset_type_id'=>$type->id];
    }

    public function test_quota_site_boundary_inactive_still_counts_and_edit_allowed(): void
    {
        [$tenant] = $this->quotaFixture();
        $site = $this->quotaSite('FIRST');
        $site->update(['is_active'=>false,'name'=>'Updated']);
        $this->invalid(fn () => $this->quotaSite('SECOND'), 'quota');
        $this->assertDatabaseCount('sites', 1);
        $this->assertDatabaseHas('sites', ['id'=>$site->id,'tenant_id'=>$tenant->id,'name'=>'Updated']);
    }

    public function test_quota_zero_and_unlimited(): void
    {
        $this->quotaFixture(['locations.max'=>0,'templates.max'=>null]);
        $this->invalid(fn () => $this->quotaSite('ZERO'), 'quota');
        foreach (['A','B'] as $code) \App\Models\InspectionTemplate::create(['code'=>$code,'name'=>$code]);
        $this->assertDatabaseCount('sites', 0);
        $this->assertDatabaseCount('inspection_templates', 2);
    }

    public function test_quota_asset_boundary_inactive_row_remains_counted(): void
    {
        $this->quotaFixture();
        $parents = $this->quotaParents();
        $asset = \App\Models\Asset::create(['code'=>'A','name'=>'A'] + $parents);
        $asset->update(['is_active'=>false]);
        $this->invalid(fn () => \App\Models\Asset::create(['code'=>'B','name'=>'B'] + $parents), 'quota');
        $this->assertDatabaseCount('assets', 1);
    }

    public function test_quota_template_root_boundary(): void
    {
        $this->quotaFixture();
        $template = \App\Models\InspectionTemplate::create(['code'=>'A','name'=>'A']);
        $template->update(['name'=>'New name']);
        $this->invalid(fn () => \App\Models\InspectionTemplate::create(['code'=>'B','name'=>'B']), 'quota');
        $this->assertDatabaseCount('inspection_templates', 1);
    }

    public function test_quota_membership_inactive_and_reactivation(): void
    {
        [$tenant,$admin,$member] = $this->quotaFixture();
        $this->actingAs($admin);
        $inactive = TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'status'=>'inactive']);
        $this->invalid(fn () => $inactive->forceFill(['status'=>'active'])->saveOrFail(), 'quota');
        $this->assertDatabaseHas('tenant_memberships',['id'=>$inactive->id,'status'=>'inactive']);
        $member->forceFill(['status'=>'inactive'])->saveOrFail();
        $inactive->refresh()->forceFill(['status'=>'active'])->saveOrFail();
        $this->invalid(fn () => $member->forceFill(['status'=>'active'])->saveOrFail(), 'quota');
        $this->assertSame(1, DB::table('tenant_memberships')->where('tenant_id',$tenant->id)->where('status','active')->count());
    }

    public function test_quota_active_membership_insert_denied_even_for_super_admin(): void
    {
        [$tenant,$admin] = $this->quotaFixture();
        $this->actingAs($admin);
        $this->invalid(fn () => TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'status'=>'active']), 'quota');
        $this->assertDatabaseCount('tenant_memberships', 1);
    }

    public function test_quota_tenant_isolation(): void
    {
        [$a] = $this->quotaFixture();
        $this->quotaSite('FIRST');
        [$b] = $this->quotaFixture();
        $this->quotaSite('FIRST');
        $this->invalid(fn () => $this->quotaSite('SECOND'), 'quota');
        $this->assertDatabaseHas('sites',['tenant_id'=>$a->id,'code'=>'FIRST']);
        $this->assertDatabaseHas('sites',['tenant_id'=>$b->id,'code'=>'FIRST']);
        $this->assertDatabaseCount('sites', 2);
    }

    public function test_quota_rollback_releases_capacity(): void
    {
        $this->quotaFixture();
        DB::beginTransaction();
        try { $this->quotaSite('ROLLBACK'); }
        finally { DB::rollBack(); }
        $this->quotaSite('SUCCESS');
        $this->assertDatabaseCount('sites', 1);
        $this->assertDatabaseMissing('sites',['code'=>'ROLLBACK']);
    }

    public function test_quota_current_grant_and_expiry_over_limit_preserves_data(): void
    {
        [$tenant,$admin,$member] = $this->quotaFixture();
        $this->quotaSite('A');
        $this->actingAs($admin);
        $this->grant($tenant,'quota_addon','locations.max','increase',1,self::START,'2026-12-14 00:00:00');
        $this->actingAs($member->user);
        $site = $this->quotaSite('B');
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 00:00:00','UTC'));
        $this->invalid(fn () => $this->quotaSite('C'), 'quota');
        $site->update(['name'=>'Retained']);
        $this->assertDatabaseCount('sites', 2);
    }

    public function test_quota_never_replaces_role_or_feature(): void
    {
        $this->quotaFixture(['locations.max'=>null], 'viewer');
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->quotaSite('DENIED');
    }

    public function test_quota_unlimited_does_not_bypass_missing_feature(): void
    {
        $this->quotaFixture(['locations.max'=>null], 'owner', false);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->quotaSite('DENIED');
    }

    public function test_quota_expired_subscription_denies_capacity_even_if_unlimited(): void
    {
        $this->quotaFixture(['locations.max'=>null]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 00:00:00','UTC'));
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->quotaSite('DENIED');
    }

    public function test_quota_default_off_preserves_legacy_unmapped_create(): void
    {
        config(['inspectra-commercial.enforce'=>false,'inspectra-commercial.quota_enforce'=>false]);
        $member = TenantMembership::factory()->create(['role'=>'owner']);
        $this->actingAs($member->user);
        app(TenantContext::class)->activate($member->user,$member->tenant_id);
        $this->quotaSite('LEGACY');
        $this->assertDatabaseCount('sites', 1);
    }

    public function test_quota_unmapped_denied_even_with_commercial_flag_off(): void
    {
        config(['inspectra-commercial.enforce'=>false,'inspectra-commercial.quota_enforce'=>false]);
        $member = TenantMembership::factory()->create(['role'=>'owner']);
        $this->actingAs($member->user);
        app(TenantContext::class)->activate($member->user,$member->tenant_id);
        config(['inspectra-commercial.quota_enforce'=>true]);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->quotaSite('DENIED');
    }

    public function test_subscription_inventory_displays_pinned_name_and_unmapped_stays_null(): void
    {
        [$tenant] = $this->mapped();
        $unmapped = Tenant::factory()->create();
        $rows = collect($this->catalog()->inventory('', false, 1))->keyBy('id');
        $this->assertSame('Test plan', $rows[$tenant->id]->plan_name);
        $this->assertNull($rows[$unmapped->id]->plan_name);
        $this->assertNull($rows[$unmapped->id]->plan_version_id);
    }

    public function test_quota_membership_stale_instance_cannot_reactivate_over_limit(): void
    {
        [$tenant,$admin,$member] = $this->quotaFixture();
        $this->actingAs($admin);
        $pending = TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'status'=>'inactive']);
        $stale = $pending->fresh();
        $member->forceFill(['status'=>'inactive'])->saveOrFail();
        $pending->forceFill(['status'=>'active'])->saveOrFail();
        $pending->forceFill(['status'=>'inactive'])->saveOrFail();
        $member->forceFill(['status'=>'active'])->saveOrFail();
        $this->invalid(fn () => $stale->forceFill(['status'=>'active'])->saveOrFail(), 'quota');
        $this->assertDatabaseHas('tenant_memberships',['id'=>$pending->id,'status'=>'inactive']);
    }
    public function test_trial_registration_disabled_by_default(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_trial_registration_creates_pinned_owner_and_requires_verification(): void
    {
        $this->admin();
        $v = $this->published('public-trial', 'trial', 1, true);
        auth()->logout();
        config(['inspectra-commercial.registration'=>true,'inspectra-commercial.enforce'=>true,
            'inspectra-commercial.quota_enforce'=>true,'inspectra-commercial.storage_enforce'=>true,
            'inspectra-commercial.trial_version'=>$v['id'],'inspectra-commercial.trial_days'=>14]);
        $u = app(\App\Services\Saas\TrialRegistration::class)->register(['name'=>'New owner','company'=>'New company',
            'email'=>'new@example.com','password'=>'a-strong-password-123','password_confirmation'=>'a-strong-password-123']);
        $m = DB::table('tenant_memberships')->where('user_id',$u->id)->first();
        $sub = DB::table('tenant_subscriptions')->where('tenant_id',$m->tenant_id)->first();
        $this->assertSame('owner',$m->role);
        $this->assertSame('self_registration',$sub->source);
        $this->assertSame($v['id'],(int)$sub->plan_version_id);
        $this->assertTrue($u->requiresTrialVerification());
        $this->assertNull($u->email_verified_at);
        $this->assertSame(0,Artisan::call('inspectra:audit-saas-subscriptions'));
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(TenantContext::class)->activate($u,$m->tenant_id);
    }

    public function test_storage_image_payload_bytes_are_decoded_not_base64_length(): void
    {
        $this->assertSame(3,\App\Services\Saas\StorageQuota::imageBytes(json_encode(['data'=>base64_encode('abc'),'bytes'=>3])));
        $this->assertSame(0,\App\Services\Saas\StorageQuota::imageBytes(json_encode('ordinary answer')));
        $this->expectException(\UnexpectedValueException::class);
        \App\Services\Saas\StorageQuota::imageBytes(json_encode(['data'=>base64_encode('abc'),'bytes'=>2]));
    }

    public function test_cutover_check_rejects_unmapped_active_tenant(): void
    {
        Tenant::factory()->create();
        $this->assertSame(1,Artisan::call('inspectra:check-saas-cutover'));
    }

    public function test_usage_snapshot_is_tenant_scoped(): void
    {
        $this->admin();
        $a=Tenant::factory()->create();$b=Tenant::factory()->create();
        \App\Models\TenantMembership::factory()->create(['tenant_id'=>$b->id,'status'=>'active']);
        $usage=app(\App\Services\Saas\UsageSnapshot::class)->admin($a->id);
        $this->assertSame(0,$usage['rows'][0]['used']);
        $this->assertSame('unmapped',$usage['state']);
    }
    public function test_storage_zero_limit_denies_growth_and_allows_no_growth(): void
    {
        $this->admin();$tenant=Tenant::factory()->create();
        $v=$this->published('storage-zero','monthly',10,true,['storage.bytes'=>0]);
        $this->assign($tenant->id,$v['id']);
        $user=User::factory()->create();
        TenantMembership::factory()->create(['tenant_id'=>$tenant->id,'user_id'=>$user->id,'role'=>'owner','status'=>'active']);
        $this->actingAs($user);app(TenantContext::class)->activate($user,$tenant->id);
        config(['inspectra-commercial.storage_enforce'=>true]);
        $guard=app(\App\Services\Saas\StorageQuota::class);
        DB::transaction(fn()=>$guard->check($tenant->id,0,0,'branding.custom'));
        $this->expectException(ValidationException::class);
        DB::transaction(fn()=>$guard->check($tenant->id,0,1,'branding.custom'));
    }
    public function test_owner_members_create_and_release_seat(): void
    {
        [$tenant,$admin,$owner]=$this->quotaFixture(['users.max'=>2]);
        $service=app(\App\Services\Saas\OwnerMembers::class);
        $data=['name'=>'New member','email'=>'new-member@example.test','role'=>'inspector','password'=>'LongPassword123!','password_confirmation'=>'LongPassword123!'];
        $id=$service->create($data);
        $this->assertSame(2,$service->listing()['used']);
        try {$service->create(array_replace($data,['email'=>'second@example.test']));$this->fail('Quota bypass');} catch (ValidationException $e) {$this->assertArrayHasKey('quota',$e->errors());}
        $this->assertDatabaseMissing('users',['email'=>'second@example.test']);
        $service->change($id,'deactivate');
        $this->assertSame(1,$service->listing()['used']);
        $service->change($id,'activate');
        $service->change($id,'role','viewer');
        $service->change($id,'remove');
        $this->assertDatabaseMissing('tenant_memberships',['id'=>$id]);
        $this->assertDatabaseHas('users',['email'=>'new-member@example.test']);
        $this->assertSame(5,DB::table('tenant_member_events')->where('tenant_id',$tenant->id)->count());
    }
    public function test_owner_members_cannot_remove_owner(): void
    {
        [$tenant,$admin,$owner]=$this->quotaFixture(['users.max'=>2]);
        $this->expectException(HttpException::class);
        app(\App\Services\Saas\OwnerMembers::class)->change($owner->id,'remove');
    }
    public function test_owner_members_denies_admin_role(): void
    {
        $this->quotaFixture(['users.max'=>2],'admin');
        $this->expectException(HttpException::class);
        app(\App\Services\Saas\OwnerMembers::class)->listing();
    }
    public function test_owner_members_denies_cross_tenant_target(): void
    {
        $this->quotaFixture(['users.max'=>2]);
        config(['inspectra-commercial.quota_enforce'=>false]);
        $other=TenantMembership::factory()->create();
        $this->expectException(HttpException::class);
        app(\App\Services\Saas\OwnerMembers::class)->change($other->id,'remove');
    }
}
