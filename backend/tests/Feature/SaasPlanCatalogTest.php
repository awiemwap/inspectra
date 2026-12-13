<?php

namespace Tests\Feature;

use App\Filament\Pages\SubscriptionPlans;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Saas\PlanCatalog;
use App\Services\Saas\SaasRegistry;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantPermissions;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class SaasPlanCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never migrate the development/production database.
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
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($user);

        return $user;
    }

    private function catalog(): PlanCatalog
    {
        return app(PlanCatalog::class);
    }

    private function registry(): SaasRegistry
    {
        return app(SaasRegistry::class);
    }

    private function draft(string $slug = 'starter-test'): array
    {
        return $this->catalog()->create($slug, 'Test plan', 'Test setup');
    }

    private function editor(array $version): array
    {
        return $this->registry()->editor($version['settings']);
    }

    private function save(array $version, array $draft): array
    {
        return $this->catalog()->save($version['plan_id'], $version['id'], $version['edit_revision'], $draft, 'Test edit');
    }

    private function publish(array $version): array
    {
        return $this->catalog()->publish($version['plan_id'], $version['id'], $version['edit_revision'], 'Test publication');
    }

    private function published(string $slug = 'starter-test'): array
    {
        $version = $this->draft($slug);
        $draft = $this->editor($version);
        $draft['price_minor'] = 10000;
        $draft['features'][0]['enabled'] = true;

        return $this->publish($this->save($version, $draft));
    }

    private function invalid(callable $action, string $field): void
    {
        try {
            $action();
            $this->fail('Invalid catalog action accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    private function denied(callable $action, int $code = 403): void
    {
        try {
            $action();
            $this->fail('Unauthorized catalog action accepted.');
        } catch (HttpException $e) {
            $this->assertSame($code, $e->getStatusCode());
        }
    }

    public function test_migration_creates_empty_catalog_without_subscriptions_or_seed_prices(): void
    {
        $this->assertDatabaseCount('subscription_plans', 0);
        $this->assertDatabaseCount('subscription_plan_versions', 0);
        $this->assertDatabaseCount('subscription_plan_events', 0);
        $this->assertFalse(Schema::hasTable('tenant_subscriptions'));
    }

    public function test_registry_has_stable_complete_translated_keys(): void
    {
        $this->assertCount(18, SaasRegistry::FEATURES);
        $this->assertCount(5, SaasRegistry::QUOTAS);
        SaasRegistry::assertGraph(SaasRegistry::FEATURES);
        foreach ([...array_column(SaasRegistry::FEATURES, 'label'), ...array_values(SaasRegistry::QUOTAS)] as $key) {
            $this->assertTrue(app('translator')->hasForLocale($key, 'en'));
            $this->assertTrue(app('translator')->hasForLocale($key, 'id'));
        }
        $config = $this->registry()->normalize($this->registry()->blank('Test'));
        $this->assertSame(array_keys(SaasRegistry::FEATURES), array_keys($config['feature_flags']));
        $this->assertSame(array_keys(SaasRegistry::QUOTAS), array_keys($config['quota_limits']));
        $this->assertNotContains(true, $config['feature_flags']);
    }

    public function test_registry_rejects_dependency_cycles(): void
    {
        $this->expectException(\LogicException::class);
        SaasRegistry::assertGraph(['a.one' => ['depends' => ['b.two']], 'b.two' => ['depends' => ['a.one']]]);
    }

    public function test_registry_rejects_missing_dependency(): void
    {
        $this->expectException(\LogicException::class);
        SaasRegistry::assertGraph(['a.one' => ['depends' => ['b.two']]]);
    }

    public function test_admin_creates_draft_and_atomic_audit(): void
    {
        $admin = $this->admin();
        $version = $this->draft();
        $this->assertSame(1, $version['version_number']);
        $this->assertSame(0, $version['edit_revision']);
        $this->assertSame('draft', $version['status']);
        $this->assertNull($version['settings']['price_minor']);
        $this->assertSame(['mode' => 'limited', 'limit' => 0], $version['settings']['quota_limits']['assets.max']);
        $this->assertDatabaseHas('subscription_plan_events', [
            'actor_id' => $admin->id, 'action' => 'create', 'version_id' => $version['id'], 'edit_revision' => 0,
        ]);
        $this->assertDatabaseCount('subscription_plan_events', 1);
    }

    public function test_duplicate_slug_rejected_without_additional_records(): void
    {
        $this->admin();
        $this->draft();
        $this->invalid(fn () => $this->draft(), 'catalog');
        $this->assertDatabaseCount('subscription_plans', 1);
        $this->assertDatabaseCount('subscription_plan_versions', 1);
        $this->assertDatabaseCount('subscription_plan_events', 1);
    }

    public function test_invalid_slug_and_empty_reason_are_rejected(): void
    {
        $this->admin();
        $this->invalid(fn () => $this->catalog()->create('Upper Case', 'Test', 'Reason'), 'newSlug');
        $this->invalid(fn () => $this->catalog()->create('test', 'Test', ' '), 'reason');
        $this->assertDatabaseCount('subscription_plans', 0);
    }

    public function test_owner_is_not_platform_admin_and_normal_tenant_permissions_unchanged(): void
    {
        $membership = TenantMembership::factory()->create(['role' => 'owner']);
        $this->actingAs($membership->user);
        app(TenantContext::class)->activate($membership->user, $membership->tenant_id);
        $this->assertTrue(app(TenantPermissions::class)->allows('dashboard.view'));
        $this->assertTrue(app(TenantPermissions::class)->allows('assets.manage'));
        $this->denied(fn () => $this->draft());
        $this->denied(fn () => $this->catalog()->plans());
        $this->get('/admin/subscription-plans')->assertForbidden();
        app(TenantContext::class)->clear();
    }

    public function test_platform_admin_without_membership_cannot_operate_tenant_by_catalog(): void
    {
        $admin = $this->admin();
        $this->published();
        $this->assertDatabaseMissing('tenant_memberships', ['user_id' => $admin->id]);
        $this->assertFalse(app(TenantPermissions::class)->allows('dashboard.view'));
        $this->assertFalse(Schema::hasTable('tenant_subscriptions'));
    }

    public function test_revocation_freshly_denies_all_catalog_entrypoints(): void
    {
        $admin = $this->admin();
        $version = $this->draft();
        $published = $this->published('published-test');
        DB::table('users')->where('id', $admin->id)->update(['is_super_admin' => false]);
        $this->assertFalse(SubscriptionPlans::canAccess());
        foreach ([
            fn () => $this->catalog()->plans(),
            fn () => $this->catalog()->versions($version['plan_id']),
            fn () => $this->catalog()->version($version['plan_id'], $version['id']),
            fn () => $this->catalog()->history($version['plan_id'], $version['id']),
            fn () => $this->save($version, $this->editor($version)),
            fn () => $this->publish($version),
            fn () => $this->catalog()->clonePublished($published['plan_id'], $published['id'], 'Revoked'),
        ] as $action) {
            $this->denied($action);
        }
    }

    public function test_invalid_extra_fields_and_forged_identity_are_rejected(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        $this->invalid(fn () => $this->save($version, $draft + ['actor_id' => 999]), 'draft');
        $this->invalid(fn () => $this->save($version, $draft + ['tenant_id' => 'fake']), 'draft');
        $this->assertDatabaseCount('subscription_plan_events', 1);
    }

    public function test_unknown_duplicate_missing_and_non_boolean_feature_are_rejected(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        $unknown = $draft;
        $unknown['features'][0]['key'] = 'unknown.feature';
        $duplicate = $draft;
        $duplicate['features'][0] = $duplicate['features'][1];
        $missing = $draft;
        array_pop($missing['features']);
        $wrong = $draft;
        $wrong['features'][0]['enabled'] = 'true';
        foreach ([$unknown, $duplicate, $missing, $wrong] as $bad) {
            $this->invalid(fn () => $this->save($version, $bad), 'draft.features');
        }
    }

    public function test_quota_validation_explicit_finite_unlimited_and_unknown(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        foreach ([-1, '1.2', 1.2, true, null, '9999999999999999', '02', '1e3'] as $bad) {
            $copy = $draft;
            $copy['quotas'][0]['limit'] = $bad;
            $this->invalid(fn () => $this->save($version, $copy), 'draft.quotas');
        }
        $bad = $draft;
        $bad['quotas'][0]['mode'] = 'unlimited';
        $this->invalid(fn () => $this->save($version, $bad), 'draft.quotas');
        $bad = $draft;
        $bad['quotas'][0]['key'] = 'unknown.max';
        $this->invalid(fn () => $this->save($version, $bad), 'draft.quotas');
        $draft['quotas'][0]['mode'] = 'unlimited';
        $draft['quotas'][0]['limit'] = '';
        $draft['quotas'][1]['limit'] = '42';
        $next = $this->save($version, $draft);
        $this->assertSame(['mode' => 'unlimited', 'limit' => null], $next['settings']['quota_limits']['users.max']);
        $this->assertSame(42, $next['settings']['quota_limits']['locations.max']['limit']);
    }

    public function test_price_currency_interval_validation(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        foreach ([-1, 1.5, '3.50', '1e3', false, '1000000000001'] as $bad) {
            $copy = $draft;
            $copy['price_minor'] = $bad;
            $this->invalid(fn () => $this->save($version, $copy), 'draft.price_minor');
        }
        $bad = $draft;
        $bad['currency'] = 'XXX';
        $this->invalid(fn () => $this->save($version, $bad), 'draft');
        $bad = $draft;
        $bad['billing_interval'] = 'lifetime';
        $this->invalid(fn () => $this->save($version, $bad), 'draft');
        $bad = $draft;
        $bad['billing_interval'] = 'trial';
        $bad['price_minor'] = 1000;
        $this->invalid(fn () => $this->save($version, $bad), 'draft.price_minor');
        $draft['billing_interval'] = 'trial';
        $draft['price_minor'] = '0';
        $published = $this->publish($this->save($version, $draft));
        $this->assertSame(0, $published['settings']['price_minor']);
    }

    public function test_save_persists_normalized_settings_and_revision_audit(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        $draft['name'] = ' Renamed ';
        $draft['price_minor'] = '12000';
        $draft['features'] = array_reverse($draft['features']);
        $after = $this->save($version, $draft);
        $this->assertSame('Renamed', $after['settings']['name']);
        $this->assertSame(12000, $after['settings']['price_minor']);
        $this->assertSame(1, $after['edit_revision']);
        $this->assertSame(array_keys(SaasRegistry::FEATURES), array_keys($after['settings']['feature_flags']));
        $event = DB::table('subscription_plan_events')->where('action', 'save')->first();
        $this->assertSame(0, json_decode($event->before_snapshot, true)['edit_revision']);
        $this->assertSame(1, json_decode($event->after_snapshot, true)['edit_revision']);
    }

    public function test_noop_save_does_not_increment_or_duplicate_audit(): void
    {
        $this->admin();
        $version = $this->draft();
        $after = $this->save($version, $this->editor($version));
        $this->assertSame($version, $after);
        $this->assertDatabaseCount('subscription_plan_events', 1);
    }

    public function test_stale_edit_and_publish_rejected(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        $draft['price_minor'] = 100;
        $after = $this->save($version, $draft);
        $this->invalid(fn () => $this->save($version, $draft), 'catalog');
        $this->invalid(fn () => $this->publish($version), 'catalog');
        $this->assertSame($after, $this->catalog()->version($after['plan_id'], $after['id']));
        $this->assertDatabaseCount('subscription_plan_events', 2);
    }

    public function test_publish_requires_explicit_price_and_dependencies(): void
    {
        $this->admin();
        $version = $this->draft();
        $this->invalid(fn () => $this->publish($version), 'draft.price_minor');
        $draft = $this->editor($version);
        $draft['price_minor'] = 0;
        $draft['features'][1]['enabled'] = true; // Advanced, basic remains disabled.
        $after = $this->save($version, $draft);
        $this->invalid(fn () => $this->publish($after), 'draft.features');
        $this->assertSame('draft', $this->catalog()->version($after['plan_id'], $after['id'])['status']);
        $draft['features'][0]['enabled'] = true;
        $published = $this->publish($this->save($after, $draft));
        $this->assertSame('published', $published['status']);
    }

    public function test_published_version_immutable_no_second_publish(): void
    {
        $this->admin();
        $version = $this->published();
        $draft = $this->editor($version);
        $draft['price_minor'] = 1;
        $this->invalid(fn () => $this->save($version, $draft), 'catalog');
        $this->invalid(fn () => $this->publish($version), 'catalog');
        $this->assertSame($version, $this->catalog()->version($version['plan_id'], $version['id']));
        $this->assertDatabaseCount('subscription_plan_events', 3);
    }

    public function test_clone_creates_separate_draft_and_keeps_published_snapshot(): void
    {
        $this->admin();
        $published = $this->published();
        $clone = $this->catalog()->clonePublished($published['plan_id'], $published['id'], 'Second version');
        $this->assertSame('draft', $clone['status']);
        $this->assertSame(2, $clone['version_number']);
        $this->assertSame(0, $clone['edit_revision']);
        $this->assertSame($published['settings'], $clone['settings']);
        $draft = $this->editor($clone);
        $draft['price_minor'] = 20000;
        $second = $this->publish($this->save($clone, $draft));
        $this->assertSame(20000, $second['settings']['price_minor']);
        $this->assertSame($published, $this->catalog()->version($published['plan_id'], $published['id']));
        $this->assertDatabaseCount('subscription_plan_versions', 2);
    }

    public function test_one_draft_per_plan_and_draft_cannot_be_clone_source(): void
    {
        $this->admin();
        $published = $this->published();
        $clone = $this->catalog()->clonePublished($published['plan_id'], $published['id'], 'Second');
        $this->invalid(fn () => $this->catalog()->clonePublished($published['plan_id'], $published['id'], 'Duplicate'), 'catalog');
        $this->invalid(fn () => $this->catalog()->clonePublished($clone['plan_id'], $clone['id'], 'Draft'), 'catalog');
        $this->assertDatabaseCount('subscription_plan_versions', 2);
    }

    public function test_version_ids_must_belong_to_selected_plan(): void
    {
        $this->admin();
        $a = $this->draft('test-a');
        $b = $this->published('test-b');
        $this->denied(fn () => $this->catalog()->version($a['plan_id'], $b['id']), 404);
        $this->denied(fn () => $this->catalog()->save($a['plan_id'], $b['id'], 0, $this->editor($b), 'Wrong'), 404);
        $this->denied(fn () => $this->catalog()->clonePublished($a['plan_id'], $b['id'], 'Wrong'), 404);
    }

    public function test_audit_failure_rolls_back_create_transaction(): void
    {
        $this->admin();
        DB::statement("CREATE TRIGGER reject_catalog_event BEFORE INSERT ON subscription_plan_events BEGIN SELECT RAISE(ABORT, 'audit failure'); END");
        try {
            $this->draft();
            $this->fail('Expected audit failure.');
        } catch (QueryException) {
            $this->assertDatabaseCount('subscription_plans', 0);
            $this->assertDatabaseCount('subscription_plan_versions', 0);
            $this->assertDatabaseCount('subscription_plan_events', 0);
        }
    }

    public function test_audit_failure_rolls_back_publish_transaction(): void
    {
        $this->admin();
        $version = $this->draft();
        $draft = $this->editor($version);
        $draft['price_minor'] = 50;
        $after = $this->save($version, $draft);
        DB::statement("CREATE TRIGGER reject_catalog_event BEFORE INSERT ON subscription_plan_events BEGIN SELECT RAISE(ABORT, 'audit failure'); END");
        try {
            $this->publish($after);
            $this->fail('Expected audit failure.');
        } catch (QueryException) {
            $this->assertSame($after, $this->catalog()->version($after['plan_id'], $after['id']));
            $this->assertDatabaseCount('subscription_plan_events', 2);
        }
    }

    public function test_db_unique_constraint_prevents_second_draft(): void
    {
        $this->admin();
        $version = $this->draft();
        $row = (array) DB::table('subscription_plan_versions')->where('id', $version['id'])->first();
        unset($row['id']);
        $row['version_number'] = 2;
        $this->expectException(QueryException::class);
        DB::table('subscription_plan_versions')->insert($row);
    }

    public function test_commercial_audit_detects_tampered_snapshot(): void
    {
        $this->admin();
        $published = $this->published();
        $clone = $this->catalog()->clonePublished($published['plan_id'], $published['id'], 'Next');
        $this->assertSame(0, Artisan::call('inspectra:audit-saas-catalog'));
        $output = Artisan::output();
        $this->assertStringContainsString('Total anomalies: 0', $output);
        DB::table('subscription_plan_versions')->where('id', $clone['id'])->update(['name' => 'Tampered']);
        $this->assertSame(1, Artisan::call('inspectra:audit-saas-catalog'));
    }

    public function test_commercial_catalog_search_and_pagination(): void
    {
        $this->admin();
        for ($i = 1; $i <= 26; $i++) {
            $this->draft('plan-'.$i);
        }
        $first = $this->catalog()->plans('', 1);
        $this->assertCount(25, $first['rows']);
        $this->assertTrue($first['more']);
        $second = $this->catalog()->plans('', 2);
        $this->assertCount(1, $second['rows']);
        $this->assertFalse($second['more']);
        $this->assertSame('plan-26', $this->catalog()->plans('plan-26')['rows'][0]->slug);
    }

    public function test_admin_http_catalog_page_loads(): void
    {
        $this->admin();
        $this->draft('admin-test');
        $this->get('/admin/subscription-plans')->assertOk()->assertSee(__('inspectra-ui.saas_catalog'))->assertSee('admin-test');
    }

    public function test_livewire_admin_creates_saves_publishes_and_clones(): void
    {
        $this->admin();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(SubscriptionPlans::class)
            ->set('newSlug', 'livewire-test')
            ->set('newName', 'Catalog test')
            ->set('createReason', 'Create from page')
            ->call('createPlan')->assertHasNoErrors()->assertSet('status', 'draft')
            ->set('draft.price_minor', '1000')
            ->set('reason', 'Save price')
            ->call('saveDraft')->assertHasNoErrors()->assertSet('revision', 1)
            ->set('reason', 'Publish')
            ->call('publishDraft')->assertHasNoErrors()->assertSet('status', 'published')
            ->set('reason', 'Clone')
            ->call('cloneVersion')->assertHasNoErrors()->assertSet('status', 'draft')->assertSet('revision', 0);
        $this->assertDatabaseCount('subscription_plan_versions', 2);
        $this->assertDatabaseCount('subscription_plan_events', 4);
    }
}
