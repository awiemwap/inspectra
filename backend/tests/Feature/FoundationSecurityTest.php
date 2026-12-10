<?php
namespace Tests\Feature;
use App\Models\{User, TenantMembership};
use App\Tenancy\{TenantContext, TenantPermissions};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class FoundationSecurityTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    public function test_complete_permission_matrix(): void {
        $matrix = [
            'dashboard.view'=> 'OASIV', 'assets.view'=>'OASIV',
            'assets.manage'=>'OAS', 'schedules.manage'=>'OAS', 'inspections.verify'=>'OAS',
            'inspections.perform'=>'OASI', 'reports.view'=>'OASV', 'members.manage'=>'OA',
            'tenant.settings'=>'O', 'subscription.manage'=>'O', 'templates.view'=>'OASIV', 'templates.manage'=>'OAS', 'templates.publish'=>'OAS', 'templates.assign'=>'OAS', 'unknown'=>'',
        ];
        foreach (['owner'=>'O','admin'=>'A','supervisor'=>'S','inspector'=>'I','viewer'=>'V'] as $role=>$code) {
            $m=TenantMembership::factory()->create(['role'=>$role]);
            $this->actingAs($m->user);
            app(TenantContext::class)->activate($m->user,$m->tenant_id);
            foreach ($matrix as $permission=>$allowed) $this->assertSame(str_contains($allowed,$code),app(TenantPermissions::class)->allows($permission),$role.' / '.$permission);
            app(TenantContext::class)->clear();
        }
    }
    public function test_failed_activation_clears_previous_context(): void {
        $a=TenantMembership::factory()->create(); $b=TenantMembership::factory()->create();
        $c=app(TenantContext::class); $c->activate($a->user,$a->tenant_id);
        try { $c->activate($a->user,$b->tenant_id); $this->fail('Unauthorized activation succeeded'); } catch (AuthorizationException) { $this->assertTrue(true); }
        $this->expectException(AuthorizationException::class); $c->id();
    }
    public function test_role_downgrade_takes_effect_immediately(): void {
        $m=TenantMembership::factory()->create(['role'=>'owner']); $this->actingAs($m->user);
        app(TenantContext::class)->activate($m->user,$m->tenant_id);
        $p=app(TenantPermissions::class); $this->assertTrue($p->allows('members.manage'));
        $m->forceFill(['role'=>'viewer'])->saveOrFail();
        $this->assertFalse($p->allows('members.manage'));
        $this->assertTrue($p->allows('reports.view'));
    }
    public function test_sensitive_fields_are_not_fillable(): void {
        $this->assertFalse((new User)->isFillable('is_super_admin'));
        foreach (['tenant_id','user_id','role','status'] as $field) $this->assertFalse((new TenantMembership)->isFillable($field));
    }
    public function test_revoked_membership_denies_next_http_request(): void {
        $a=TenantMembership::factory()->create();
        TenantMembership::factory()->create(['user_id'=>$a->user_id]);
        $this->actingAs($a->user)->get('/app/'.$a->tenant_id)->assertOk();
        $a->forceFill(['status'=>'inactive'])->saveOrFail();
        $this->get('/app/'.$a->tenant_id)->assertNotFound();
    }
}
