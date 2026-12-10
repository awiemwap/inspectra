<?php
namespace Tests\Feature;
use App\Models\{Site,Building,Floor,Area,AssetCategory,AssetType,Asset,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{AssetCategoryResource,AssetTypeResource,AssetResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class AssetCrudTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate',['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate(string $role): TenantMembership { $m=TenantMembership::factory()->create(['role'=>$role]); $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); return $m; }
    private function data(): array { return ['code'=>'HQ','name'=>'Head office','is_active'=>true]; }
    private function parents(): array {
        $d=$this->data(); $s=Site::create($d); $b=Building::create($d+['site_id'=>$s->id]); $f=Floor::create($d+['building_id'=>$b->id]); $a=Area::create($d+['floor_id'=>$f->id]);
        $c=AssetCategory::create($d); $t=AssetType::create($d+['asset_category_id'=>$c->id]); return ['area_id'=>$a->id,'asset_type_id'=>$t->id];
    }
    public function test_role_matrix(): void { foreach (['owner','admin','supervisor','inspector','viewer'] as $role) { $this->activate($role); foreach ([AssetCategoryResource::class,AssetTypeResource::class,AssetResource::class] as $r) { $this->assertTrue($r::canViewAny()); $this->assertSame(in_array($role,['owner','admin','supervisor']),$r::canCreate()); } } }
    public function test_viewer_cannot_write(): void { $this->activate('viewer'); $this->expectException(AuthorizationException::class); AssetCategoryResource::validatedData($this->data()); }
    public function test_cross_tenant_parents(): void { $this->activate('owner'); $p=$this->parents(); $this->activate('owner'); try { AssetResource::validatedData($this->data()+$p); $this->fail('Expected validation failure'); } catch (ValidationException $e) { $this->assertArrayHasKey('area_id',$e->errors()); $this->assertArrayHasKey('asset_type_id',$e->errors()); } }
    public function test_cross_tenant_category(): void { $this->activate('owner'); $c=AssetCategory::create($this->data()); $this->activate('owner'); $this->expectException(ValidationException::class); AssetTypeResource::validatedData($this->data()+['asset_category_id'=>$c->id]); }
    public function test_asset_code_unique_across_areas(): void { $this->activate('owner'); $p=$this->parents(); Asset::create($this->data()+$p); $this->expectException(ValidationException::class); AssetResource::validatedData($this->data()+$p); }
    public function test_edit_preserves_attributes_and_rejects_forged_fields(): void { $this->activate('owner'); $p=$this->parents(); $a=Asset::create($this->data()+$p+['attributes_data'=>['capacity'=>6]]); $d=AssetResource::validatedData($this->data()+$p+['tenant_id'=>'forged','attributes_data'=>['capacity'=>99]],$a); $this->assertArrayNotHasKey('tenant_id',$d); $this->assertArrayNotHasKey('attributes_data',$d); $a->fill($d)->saveOrFail(); $this->assertSame(['capacity'=>6],$a->fresh()->attributes_data); $this->assertFalse(AssetResource::canDelete($a)); $this->activate('owner'); $this->assertFalse(AssetResource::canEdit($a)); }
    public function test_type_code_scoped_to_category(): void { $this->activate('owner'); $c=AssetCategory::create($this->data()); $other=AssetCategory::create(['code'=>'OTHER','name'=>'Other']); AssetType::create($this->data()+['asset_category_id'=>$c->id]); $this->assertSame('HQ',AssetTypeResource::validatedData($this->data()+['asset_category_id'=>$other->id])['code']); $this->expectException(ValidationException::class); AssetTypeResource::validatedData($this->data()+['asset_category_id'=>$c->id]); }
}
