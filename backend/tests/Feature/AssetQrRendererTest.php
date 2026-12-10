<?php
namespace Tests\Feature;
use App\Models\{Site,Building,Floor,Area,AssetCategory,AssetType,Asset,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{AssetCategoryResource,AssetTypeResource,AssetResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class AssetQrRendererTest extends TestCase {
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
    public function test_svg_and_png_render(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a);
        $r=app(\App\Services\AssetQrRenderer::class);
        $this->assertStringContainsString('<svg',$r->render($a));
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n",$r->render($a,'png'));
    }
    public function test_cross_tenant_render_denied(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a); $this->activate('owner');
        $this->expectException(AuthorizationException::class); app(\App\Services\AssetQrRenderer::class)->render($a);
    }
    public function test_viewer_render_denied(): void {
        $m=$this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a); $m->role='viewer'; $m->saveOrFail();
        $this->expectException(AuthorizationException::class); app(\App\Services\AssetQrRenderer::class)->render($a);
    }
    public function test_missing_identity(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents());
        $this->assertNull(app(\App\Services\AssetQrRenderer::class)->identity($a));
    }
}
