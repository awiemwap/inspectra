<?php
namespace Tests\Feature;
use App\Models\{Site,Building,Floor,Area,AssetCategory,AssetType,Asset,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{AssetCategoryResource,AssetTypeResource,AssetResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class AssetQrFoundationTest extends TestCase {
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
    private function issue(Asset $asset): \App\Models\AssetQrIdentity { return app(\App\Services\AssetQrService::class)->issue($asset); }
    public function test_issue_and_reissue_are_idempotent(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents());
        $q=$this->issue($a); $again=$this->issue($a);
        $this->assertSame($q->id,$again->id); $this->assertSame($q->token,$again->token);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/',$q->token);
        $this->assertSame($a->id,$q->asset->id);
        $this->assertArrayNotHasKey('token',$q->toArray());
    }
    public function test_distinct_assets_have_distinct_tokens(): void {
        $this->activate('owner'); $p=$this->parents();
        $a=Asset::create($this->data()+$p); $b=Asset::create(['code'=>'B','name'=>'B']+$p);
        $this->assertNotSame($this->issue($a)->token,$this->issue($b)->token);
    }
    public function test_cross_tenant_issue_denied(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a);
        $this->activate('owner'); $this->assertSame(0,\App\Models\AssetQrIdentity::query()->count());
        $this->expectException(AuthorizationException::class); $this->issue($a);
    }
    public function test_viewer_cannot_issue(): void {
        $m=$this->activate('owner'); $a=Asset::create($this->data()+$this->parents());
        $m->role='viewer'; $m->saveOrFail();
        $this->expectException(AuthorizationException::class); $this->issue($a);
    }
    public function test_inactive_asset_cannot_issue(): void {
        $this->activate('owner'); $a=Asset::create(['is_active'=>false]+$this->data()+$this->parents());
        $this->expectException(AuthorizationException::class); $this->issue($a);
    }
    public function test_cross_tenant_foreign_key_rejected(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents());
        $m=$this->activate('owner');
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('asset_qr_identities')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$m->tenant_id,'asset_id'=>$a->id,'token'=>bin2hex(random_bytes(32))]);
    }
    public function test_missing_context_denied(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); app(TenantContext::class)->clear();
        $this->expectException(AuthorizationException::class); $this->issue($a);
    }
}
