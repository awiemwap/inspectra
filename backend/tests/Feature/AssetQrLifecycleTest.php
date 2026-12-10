<?php
namespace Tests\Feature;
use App\Models\{Site,Building,Floor,Area,AssetCategory,AssetType,Asset,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{AssetCategoryResource,AssetTypeResource,AssetResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class AssetQrLifecycleTest extends TestCase {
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
    private function service(): \App\Services\AssetQrService { return app(\App\Services\AssetQrService::class); }
    public function test_resolve_active(): void { $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $q=$this->issue($a); $this->assertSame($a->id,$this->service()->resolve('inspectra:v1:'.$q->token)->id); }
    public function test_revoked_token_denied(): void { $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $q=$this->issue($a); $this->service()->revoke($a); $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class); $this->service()->resolve('inspectra:v1:'.$q->token); }
    public function test_rotation_and_history(): void { $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $q=$this->issue($a); $this->service()->revoke($a); $new=$this->service()->regenerate($a); $this->assertSame($q->id,$new->id); $this->assertNotSame($q->token,$new->token); $this->assertNull($new->revoked_at); $this->assertSame(2,DB::table('asset_qr_events')->count()); $this->assertSame($a->id,$this->service()->resolve('inspectra:v1:'.$new->token)->id); $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class); $this->service()->resolve('inspectra:v1:'.$q->token); }
    public function test_cross_tenant_resolution_denied(): void { $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $q=$this->issue($a); $this->activate('owner'); $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class); $this->service()->resolve('inspectra:v1:'.$q->token); }
    public function test_inspector_can_resolve_not_rotate(): void { $m=$this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $q=$this->issue($a); $m->role='inspector'; $m->saveOrFail(); $this->assertSame($a->id,$this->service()->resolve('inspectra:v1:'.$q->token)->id); $this->expectException(AuthorizationException::class); $this->service()->regenerate($a); }
    public function test_revoked_cannot_issue(): void { $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a); $this->service()->revoke($a); $this->expectException(AuthorizationException::class); $this->issue($a); }
    public function test_revoked_cannot_render(): void { $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a); $this->service()->revoke($a); $this->assertNull(app(\App\Services\AssetQrRenderer::class)->identity($a)); }
}
