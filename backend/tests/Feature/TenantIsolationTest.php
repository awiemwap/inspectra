<?php
namespace Tests\Feature;
use App\Models\{Tenant, TenantMembership, User};
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Artisan, DB, Schema, Route};
use Tests\TestCase;
class TenantIsolationTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') { throw new \RuntimeException('Unsafe testing database.'); }
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) { throw new \RuntimeException(Artisan::output()); }
        Schema::create('isolation_probes', function(Blueprint $t) { $t->id(); $t->foreignUlid('tenant_id')->constrained('tenants'); $t->string('name'); });
    }
    private function member(): TenantMembership { return TenantMembership::factory()->create(); }
    public function test_missing_context_denies_query(): void { $this->expectException(AuthorizationException::class); IsolationProbe::count(); }
    public function test_queries_are_isolated(): void {
        $a=$this->member(); $b=$this->member(); $c=app(TenantContext::class);
        $c->activate($a->user,$a->tenant_id); IsolationProbe::create(['name'=>'A']);
        $c->activate($b->user,$b->tenant_id); IsolationProbe::create(['name'=>'B']);
        $this->assertSame(['B'], IsolationProbe::pluck('name')->all());
        $c->activate($a->user,$a->tenant_id); $this->assertSame(['A'], IsolationProbe::pluck('name')->all());
    }
    public function test_nonmember_denied_even_super_admin(): void {
        $a=$this->member(); $u=User::factory()->create(); $u->is_super_admin=true; $u->save();
        $this->expectException(AuthorizationException::class); app(TenantContext::class)->activate($u,$a->tenant_id);
    }
    public function test_inactive_membership_denied(): void {
        $a=TenantMembership::factory()->create(['status'=>'inactive']);
        $this->expectException(AuthorizationException::class); app(TenantContext::class)->activate($a->user,$a->tenant_id);
    }
    public function test_suspended_tenant_denied(): void {
        $a=$this->member(); $t=$a->tenant; $t->status='suspended'; $t->save();
        $this->expectException(AuthorizationException::class); app(TenantContext::class)->activate($a->user,$a->tenant_id);
    }
    public function test_cross_tenant_write_denied(): void {
        $a=$this->member(); $b=$this->member(); app(TenantContext::class)->activate($a->user,$a->tenant_id);
        $p=new IsolationProbe(['name'=>'bad']); $p->tenant_id=$b->tenant_id;
        $this->expectException(AuthorizationException::class); $p->save();
    }
    public function test_stale_model_cannot_be_saved(): void {
        $a=$this->member(); $b=$this->member(); $c=app(TenantContext::class); $c->activate($a->user,$a->tenant_id); $p=IsolationProbe::create(['name'=>'A']);
        $c->activate($b->user,$b->tenant_id); $p->name='bad'; $this->expectException(AuthorizationException::class); $p->save();
    }
    public function test_middleware_validates_and_clears_context(): void {
        $a=$this->member(); $b=$this->member();
        Route::get('/test-tenant/{tenant}', fn()=>response()->json(['id'=>app(TenantContext::class)->id()]))->middleware(ResolveTenant::class);
        $this->actingAs($a->user)->getJson('/test-tenant/'.$a->tenant_id)->assertOk()->assertJson(['id'=>$a->tenant_id]);
        $this->getJson('/test-tenant/'.$b->tenant_id)->assertForbidden();
        $this->expectException(AuthorizationException::class); app(TenantContext::class)->id();
    }
}
class IsolationProbe extends Model {
    use BelongsToTenant;
    protected $table='isolation_probes'; public $timestamps=false; protected $fillable=['name'];
}
