<?php
namespace Tests\Feature;
use App\Models\{Site,Building,Floor,Area,AssetCategory,AssetType,Asset,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{AssetCategoryResource,AssetTypeResource,AssetResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class AssetQrLabelsTest extends TestCase {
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
    public function test_single_and_bulk_labels(): void {
        $this->activate('owner'); $p=$this->parents(); $a=Asset::create($this->data()+$p); $b=Asset::create(['code'=>'SECOND','name'=>'Second']+$p); $this->issue($a); $this->issue($b);
        $service=app(\App\Services\AssetQrLabels::class);
        $this->assertStringContainsString('40mm',$service->render([$a],'40x50',true));
        $html=$service->render([$a,$b,$a],'50x70'); $this->assertSame(2,substr_count($html,'data:image/svg+xml;base64,')); $this->assertStringContainsString('SECOND',$html);
    }
    public function test_cross_tenant_denied(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a); $this->activate('owner');
        $this->expectException(AuthorizationException::class); app(\App\Services\AssetQrLabels::class)->render([$a],'40x50');
    }
    public function test_viewer_denied(): void {
        $m=$this->activate('owner'); $a=Asset::create($this->data()+$this->parents()); $this->issue($a); $m->role='viewer'; $m->saveOrFail();
        $this->expectException(AuthorizationException::class); app(\App\Services\AssetQrLabels::class)->render([$a],'40x50');
    }
    public function test_invalid_size_denied(): void {
        $this->activate('owner'); $this->expectException(ValidationException::class); app(\App\Services\AssetQrLabels::class)->render([],'invalid');
    }
    public function test_missing_identity_denied(): void {
        $this->activate('owner'); $a=Asset::create($this->data()+$this->parents());
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); app(\App\Services\AssetQrLabels::class)->render([$a],'40x50');
    }
}
