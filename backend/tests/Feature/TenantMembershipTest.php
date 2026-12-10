<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Enums\TenantRole;
use App\Enums\MembershipStatus;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
class TenantMembershipTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Unsafe testing database; aborting.');
        }
        if (Artisan::call('migrate', ['--force' => true]) !== 0) { throw new \RuntimeException(Artisan::output()); }
    }
    public function test_user_can_join_multiple_tenants_with_different_roles(): void {
        $user = User::factory()->create();
        $a = Tenant::factory()->create(); $b = Tenant::factory()->create();
        $first = TenantMembership::factory()->for($user)->for($a)->create(['role' => 'owner']);
        $second = TenantMembership::factory()->for($user)->for($b)->create(['role' => 'inspector']);
        $this->assertCount(2, $user->tenantMemberships);
        $this->assertSame(TenantRole::Owner, $first->fresh()->role);
        $this->assertSame(TenantRole::Inspector, $second->fresh()->role);
        $this->assertTrue($a->memberships()->first()->user->is($user));
        $this->assertFalse($user->fresh()->is_super_admin);
    }
    public function test_duplicate_membership_is_rejected(): void {
        $membership = TenantMembership::factory()->create();
        $this->expectException(QueryException::class);
        TenantMembership::factory()->create(['tenant_id' => $membership->tenant_id, 'user_id' => $membership->user_id]);
    }
    public function test_orphan_membership_is_rejected(): void {
        $this->expectException(QueryException::class);
        TenantMembership::factory()->create(['user_id' => 999999]);
    }
    public function test_membership_defaults_and_privileged_fields_are_guarded(): void {
        $membership = new TenantMembership();
        $this->assertSame(TenantRole::Viewer, $membership->role);
        $this->assertSame(MembershipStatus::Inactive, $membership->status);
        foreach (['role', 'status', 'tenant_id', 'user_id'] as $field) { $this->assertFalse($membership->isFillable($field)); }
    }
    public function test_tenant_with_membership_cannot_be_deleted(): void {
        $membership = TenantMembership::factory()->create();
        $this->expectException(QueryException::class);
        $membership->tenant->delete();
    }
    public function test_duplicate_slug_is_rejected(): void {
        $tenant = Tenant::factory()->create();
        $this->expectException(QueryException::class);
        Tenant::factory()->create(['slug' => $tenant->slug]);
    }
}
