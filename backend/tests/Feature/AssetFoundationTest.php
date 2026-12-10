<?php
namespace Tests\Feature;
use App\Models\{Site, Building, Floor, Area, Asset, AssetCategory, AssetType, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class AssetFoundationTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate($m): void { $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); }
    private function fixture(): array {
        $s=Site::create(['code'=>'HQ','name'=>'Head office']);
        $b=Building::create(['site_id'=>$s->id,'code'=>'B','name'=>'Main']);
        $f=Floor::create(['building_id'=>$b->id,'code'=>'1','name'=>'First']);
        $a=Area::create(['floor_id'=>$f->id,'code'=>'R','name'=>'Server']);
        $c=AssetCategory::create(['code'=>'FIRE','name'=>'Fire safety']);
        $t=AssetType::create(['asset_category_id'=>$c->id,'code'=>'APAR','name'=>'Extinguisher']);
        return [$a,$c,$t];
    }
    private function asset($a,$t): Asset {
        return Asset::create(['area_id'=>$a->id,'asset_type_id'=>$t->id,'code'=>'A001','name'=>'APAR','attributes_data'=>['capacity'=>6]]);
    }
    public function test_asset_relations_and_attributes(): void {
        $m=TenantMembership::factory()->create(); $this->activate($m);
        [$a,$c,$t]=$this->fixture(); $asset=$this->asset($a,$t);
        $this->assertSame($c->id,$asset->type->category->id);
        $this->assertSame($a->id,$asset->area->id);
        $this->assertSame($m->tenant_id,$asset->tenant_id);
        $this->assertSame(6,$asset->fresh()->attributes_data['capacity']);
    }
    public function test_isolation_and_same_code(): void {
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$t]=$this->fixture(); $old=$this->asset($a,$t);
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$t]=$this->fixture(); $new=$this->asset($a,$t);
        $this->assertNull(Asset::find($old->id)); $this->assertSame($new->id,Asset::sole()->id);
    }
    public function test_cross_tenant_area_rejected(): void {
        $this->activate(TenantMembership::factory()->create()); [$old]=$this->fixture();
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$t]=$this->fixture();
        $this->expectException(QueryException::class); $this->asset($old,$t);
    }
    public function test_cross_tenant_type_rejected(): void {
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$old]=$this->fixture();
        $this->activate(TenantMembership::factory()->create()); [$a]=$this->fixture();
        $this->expectException(QueryException::class); $this->asset($a,$old);
    }
    public function test_cross_tenant_category_rejected(): void {
        $this->activate(TenantMembership::factory()->create()); [$a,$old]=$this->fixture();
        $this->activate(TenantMembership::factory()->create());
        $this->expectException(QueryException::class); AssetType::create(['asset_category_id'=>$old->id,'code'=>'X','name'=>'Invalid']);
    }
    public function test_duplicate_asset_code_rejected(): void {
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$t]=$this->fixture(); $this->asset($a,$t);
        $this->expectException(QueryException::class); $this->asset($a,$t);
    }
    public function test_referenced_type_cannot_be_deleted(): void {
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$t]=$this->fixture(); $this->asset($a,$t);
        $this->expectException(QueryException::class); $t->delete();
    }
    public function test_missing_context_denied(): void {
        $this->expectException(AuthorizationException::class); Asset::query()->count();
    }
    public function test_guarded_tenant_and_stale_write(): void {
        foreach ([Asset::class,AssetType::class,AssetCategory::class] as $class) $this->assertFalse((new $class)->isFillable('tenant_id'));
        $this->activate(TenantMembership::factory()->create()); [$a,$c,$t]=$this->fixture(); $asset=$this->asset($a,$t);
        $this->activate(TenantMembership::factory()->create());
        $this->expectException(AuthorizationException::class); $asset->update(['name'=>'Invalid']);
    }
}
