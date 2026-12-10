<?php
namespace Tests\Feature;
use App\Models\{Site, Building, Floor, Area, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class LocationFoundationTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate($m): void { $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); }
    private function site(): Site { return Site::create(['code'=>'HQ','name'=>'Head office']); }
    public function test_hierarchy(): void {
        $m=TenantMembership::factory()->create(); $this->activate($m);
        $s=$this->site(); $b=Building::create(['site_id'=>$s->id,'code'=>'B','name'=>'Main']);
        $f=Floor::create(['building_id'=>$b->id,'code'=>'1','name'=>'First']);
        $a=Area::create(['floor_id'=>$f->id,'code'=>'R','name'=>'Server']);
        $this->assertSame($s->id,$a->floor->building->site->id);
        $this->assertSame($m->tenant_id,$a->tenant_id);
        $this->assertSame($a->id,$f->areas()->firstOrFail()->id);
    }
    public function test_isolated_queries_and_codes(): void {
        $a=TenantMembership::factory()->create(); $b=TenantMembership::factory()->create();
        $this->activate($a); $s=$this->site(); $this->activate($b); $t=$this->site();
        $this->assertNull(Site::find($s->id)); $this->assertSame($t->id,Site::sole()->id);
    }
    public function test_cross_tenant_parent_rejected(): void {
        $a=TenantMembership::factory()->create(); $b=TenantMembership::factory()->create();
        $this->activate($a); $s=$this->site(); $this->activate($b);
        $this->expectException(QueryException::class);
        Building::create(['site_id'=>$s->id,'code'=>'B','name'=>'Invalid']);
    }
    public function test_duplicate_code_rejected(): void {
        $this->activate(TenantMembership::factory()->create()); $this->site();
        $this->expectException(QueryException::class); $this->site();
    }
    public function test_parent_delete_rejected(): void {
        $this->activate(TenantMembership::factory()->create()); $s=$this->site();
        Building::create(['site_id'=>$s->id,'code'=>'B','name'=>'Main']);
        $this->expectException(QueryException::class); $s->delete();
    }
    public function test_missing_context_denied(): void {
        $this->expectException(AuthorizationException::class); Site::query()->count();
    }
    public function test_tenant_id_guarded_and_stale_write_denied(): void {
        $this->assertFalse((new Site)->isFillable('tenant_id'));
        $this->activate(TenantMembership::factory()->create()); $s=$this->site();
        $this->activate(TenantMembership::factory()->create());
        $this->expectException(AuthorizationException::class); $s->update(['name'=>'Invalid']);
    }
}
