<?php
namespace Tests\Feature;
use App\Models\{Site,Building,Floor,Area,AssetCategory,AssetType,Asset,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{AssetCategoryResource,AssetTypeResource,AssetResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class AssetSecurityTest extends TestCase {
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
    private function schema(): array { return [['key'=>'capacity','label'=>'Capacity','type'=>'number','required'=>true]]; }
    public function test_schema_locked_after_registration(): void {
        $this->activate('owner'); $p=$this->parents(); $t=AssetType::findOrFail($p['asset_type_id']);
        $t->attribute_schema=\App\Services\AssetAttributes::schema($this->schema()); $t->saveOrFail();
        Asset::create($this->data()+$p+['attributes_data'=>['capacity'=>6]]);
        $this->expectException(ValidationException::class);
        AssetTypeResource::validatedData($this->data()+['asset_category_id'=>$t->asset_category_id,'attribute_schema'=>[]],$t);
    }
    public function test_type_change_rejected(): void {
        $this->activate('owner'); $p=$this->parents(); $a=Asset::create($this->data()+$p);
        $t=AssetType::create(['code'=>'OTHER','name'=>'Other','asset_category_id'=>AssetCategory::firstOrFail()->id]);
        $p['asset_type_id']=$t->id;
        $this->expectException(ValidationException::class); AssetResource::validatedData($this->data()+$p,$a);
    }
    public function test_required_attribute_enforced_on_resource(): void {
        $this->activate('owner'); $p=$this->parents(); $t=AssetType::findOrFail($p['asset_type_id']);
        $t->attribute_schema=\App\Services\AssetAttributes::schema($this->schema()); $t->saveOrFail();
        $this->expectException(ValidationException::class); AssetResource::validatedData($this->data()+$p);
    }
    public function test_valid_attributes_persist(): void {
        $this->activate('owner'); $p=$this->parents(); $t=AssetType::findOrFail($p['asset_type_id']);
        $t->attribute_schema=\App\Services\AssetAttributes::schema($this->schema()); $t->saveOrFail();
        $a=Asset::create(AssetResource::validatedData($this->data()+$p+['attributes_data'=>['capacity'=>6]]));
        $this->assertSame(['capacity'=>6],$a->fresh()->attributes_data);
    }
    public function test_revoked_membership_denies_asset_save(): void {
        $m=$this->activate('owner'); $p=$this->parents(); $a=Asset::create($this->data()+$p);
        $m->status='inactive'; $m->saveOrFail();
        $this->expectException(AuthorizationException::class); AssetResource::validatedData($this->data()+$p,$a);
    }
    public function test_cross_tenant_asset_edit_url_denied(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents());
        $b=$this->activate('owner'); $this->get('/app/'.$b->tenant_id.'/assets/'.$a->id.'/edit')->assertNotFound();
    }
}
