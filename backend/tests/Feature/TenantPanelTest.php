<?php
namespace Tests\Feature;
use App\Models\{User, TenantMembership};
use App\Tenancy\{TenantContext, TenantPermissions};
use Filament\Facades\Filament;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class TenantPanelTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    public function test_active_member_can_open_dashboard(): void {
        $m=TenantMembership::factory()->create();
        $this->actingAs($m->user)->get('/app/'.$m->tenant_id)->assertOk();
    }
    public function test_other_tenant_is_denied(): void {
        $a=TenantMembership::factory()->create(); $b=TenantMembership::factory()->create();
        $this->actingAs($a->user)->get('/app/'.$b->tenant_id)->assertNotFound();
    }
    public function test_inactive_membership_is_not_listed(): void {
        $a=TenantMembership::factory()->create(); $b=TenantMembership::factory()->create(['user_id'=>$a->user_id,'status'=>'inactive']);
        $this->assertSame([$a->tenant_id], $a->user->getTenants(Filament::getPanel('app'))->modelKeys());
        $this->assertFalse($a->user->canAccessTenant($b->tenant));
    }
    public function test_suspended_tenant_is_denied(): void {
        $m=TenantMembership::factory()->create(); $m->tenant->forceFill(['status'=>'suspended'])->save();
        $this->assertFalse($m->user->canAccessPanel(Filament::getPanel('app')));
    }
    public function test_super_admin_without_membership_is_denied(): void {
        $u=User::factory()->create(); $u->forceFill(['is_super_admin'=>true])->save();
        $this->assertFalse($u->canAccessPanel(Filament::getPanel('app')));
        $this->assertTrue($u->canAccessPanel(Filament::getPanel('admin')));
    }
    public function test_inspector_permissions_and_revocation(): void {
        $m=TenantMembership::factory()->create(['role'=>'inspector']); $this->actingAs($m->user);
        $p=app(TenantPermissions::class); $this->assertFalse($p->allows('assets.view'));
        app(TenantContext::class)->activate($m->user,$m->tenant_id);
        $this->assertTrue($p->allows('inspections.perform')); $this->assertFalse($p->allows('assets.manage')); $this->assertFalse($p->allows('unknown'));
        $m->forceFill(['status'=>'inactive'])->save(); $this->assertFalse($p->allows('inspections.perform'));
    }
}
