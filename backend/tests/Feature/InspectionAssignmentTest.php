<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class InspectionAssignmentTest extends TestCase {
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
    public function test_assignment(): void { $this->activate(); $v=$this->published(); $t=$this->type(); $a=\App\Models\InspectionAssignment::create(['asset_type_id'=>$t->id,'version_id'=>$v->id]); $this->assertTrue($a->is_active); $this->assertSame($v->id,$a->version->id); }
    public function test_draft_denied(): void { $this->activate(); $v=$this->version($this->template()); $t=$this->type(); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); \App\Models\InspectionAssignment::create(['asset_type_id'=>$t->id,'version_id'=>$v->id]); }
    public function test_duplicate_denied(): void { $this->activate(); $v=$this->published(); $t=$this->type(); $d=['asset_type_id'=>$t->id,'version_id'=>$v->id]; \App\Models\InspectionAssignment::create($d); $this->expectException(QueryException::class); \App\Models\InspectionAssignment::create($d); }
    public function test_cross_tenant_denied(): void { $this->activate(); $v=$this->published(); $this->activate(); $t=$this->type(); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); \App\Models\InspectionAssignment::create(['asset_type_id'=>$t->id,'version_id'=>$v->id]); }
    public function test_archived_can_be_disabled(): void { $this->activate(); $v=$this->published(); $t=$this->type(); $a=\App\Models\InspectionAssignment::create(['asset_type_id'=>$t->id,'version_id'=>$v->id]); $this->service()->archive($v); $a->update(['is_active'=>false]); $this->assertFalse($a->fresh()->is_active); }
}
