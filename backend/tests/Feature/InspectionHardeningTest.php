<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class InspectionHardeningTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate(): void { $m=TenantMembership::factory()->create(['role'=>\App\Enums\TenantRole::Owner]); $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); }
    private function template(): InspectionTemplate { return InspectionTemplate::create(['code'=>'APAR','name'=>'Monthly APAR']); }
    private function version($t): InspectionTemplateVersion { return InspectionTemplateVersion::create(['template_id'=>$t->id,'version'=>1,'title'=>'Monthly APAR']); }
    private function question($v, $key='condition', $position=1): InspectionQuestion { return InspectionQuestion::create(['version_id'=>$v->id,'key'=>$key,'label'=>'Condition','type'=>'pass_fail_na','position'=>$position,'config'=>['allow_na'=>true]]); }
    private function service(): \App\Services\InspectionTemplateLifecycle { return app(\App\Services\InspectionTemplateLifecycle::class); }
    private function type(): \App\Models\AssetType { $c=\App\Models\AssetCategory::create(['code'=>'FIRE','name'=>'Fire']); return \App\Models\AssetType::create(['asset_category_id'=>$c->id,'code'=>'DCP','name'=>'DCP']); }
    private function published() { $v=$this->version($this->template()); $this->question($v); return $this->service()->publish($v); }
    private function asset($type): \App\Models\Asset {
        $site=\App\Models\Site::create(['code'=>'S','name'=>'Site']);
        $building=\App\Models\Building::create(['site_id'=>$site->id,'code'=>'B','name'=>'Building']);
        $floor=\App\Models\Floor::create(['building_id'=>$building->id,'code'=>'F','name'=>'Floor']);
        $area=\App\Models\Area::create(['floor_id'=>$floor->id,'code'=>'A','name'=>'Area']);
        return \App\Models\Asset::create(['asset_type_id'=>$type->id,'area_id'=>$area->id,'code'=>'A','name'=>'Asset']);
    }
    private function fixture(): array { $this->activate(); $v=$this->published(); $t=$this->type(); $a=\App\Models\InspectionAssignment::create(['asset_type_id'=>$t->id,'version_id'=>$v->id]); return [$v,$t,$a,$this->asset($t)]; }
    private function resolve($asset) { return app(\App\Services\InspectionAssignmentResolver::class)->forAsset($asset); }
    public function test_resolves_pinned_version(): void { [$v,$t,$a,$asset]=$this->fixture(); $this->service()->publish($this->service()->cloneVersion($v)); $this->assertSame([$v->id],$this->resolve($asset)->pluck('version_id')->all()); }
    public function test_disabled_assignment_excluded(): void { [$v,$t,$a,$asset]=$this->fixture(); $a->update(['is_active'=>false]); $this->assertCount(0,$this->resolve($asset)); }
    public function test_archived_version_excluded(): void { [$v,$t,$a,$asset]=$this->fixture(); $this->service()->archive($v); $this->assertCount(0,$this->resolve($asset)); }
    public function test_inactive_asset_excluded(): void { [$v,$t,$a,$asset]=$this->fixture(); $asset->update(['is_active'=>false]); $this->assertCount(0,$this->resolve($asset)); }
    public function test_inactive_type_excluded(): void { [$v,$t,$a,$asset]=$this->fixture(); $t->update(['is_active'=>false]); $this->assertCount(0,$this->resolve($asset)); }
    public function test_cross_tenant_resolver_denied(): void { [$v,$t,$a,$asset]=$this->fixture(); $this->activate(); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->resolve($asset); }
    public function test_viewer_cannot_validate_template_write(): void { $this->activate(); $m=TenantMembership::query()->where('user_id',auth()->id())->firstOrFail(); $m->forceFill(['role'=>'viewer'])->saveOrFail(); $this->expectException(AuthorizationException::class); \App\Filament\Tenant\Resources\InspectionTemplateResource::validatedData(['code'=>'X','name'=>'X']); }
    public function test_duplicate_template_validation(): void { $this->activate(); $this->template(); $this->expectException(\Illuminate\Validation\ValidationException::class); \App\Filament\Tenant\Resources\InspectionTemplateResource::validatedData(['code'=>'APAR','name'=>'Duplicate']); }
    public function test_revoked_membership_denies_resolver(): void { [$v,$t,$a,$asset]=$this->fixture(); TenantMembership::query()->where('user_id',auth()->id())->firstOrFail()->forceFill(['status'=>'inactive'])->saveOrFail(); $this->expectException(AuthorizationException::class); $this->resolve($asset); }
}
