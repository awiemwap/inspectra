<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class InspectionTemplateFoundationTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate(): void { $m=TenantMembership::factory()->create(); $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); }
    private function template(): InspectionTemplate { return InspectionTemplate::create(['code'=>'APAR','name'=>'Monthly APAR']); }
    private function version($t): InspectionTemplateVersion { return InspectionTemplateVersion::create(['template_id'=>$t->id,'version'=>1,'title'=>'Monthly APAR']); }
    private function question($v, $key='condition', $position=1): InspectionQuestion { return InspectionQuestion::create(['version_id'=>$v->id,'key'=>$key,'label'=>'Condition','type'=>'pass_fail_na','position'=>$position,'config'=>['allow_na'=>true]]); }
    public function test_hierarchy_and_defaults(): void { $this->activate(); $t=$this->template(); $v=$this->version($t); $q=$this->question($v); $this->assertSame('draft',$v->fresh()->status); $this->assertSame($t->id,$q->version->template->id); $this->assertTrue($q->fresh()->is_required); $this->assertTrue($q->fresh()->config['allow_na']); $this->assertSame($q->id,$t->versions()->first()->questions()->first()->id); }
    public function test_tenant_isolation(): void { $this->activate(); $t=$this->template(); $v=$this->version($t); $q=$this->question($v); $this->activate(); $this->template(); $this->assertNull(InspectionTemplate::find($t->id)); $this->assertNull(InspectionTemplateVersion::find($v->id)); $this->assertNull(InspectionQuestion::find($q->id)); }
    public function test_cross_tenant_version_rejected(): void { $this->activate(); $t=$this->template(); $this->activate(); $this->expectException(QueryException::class); $this->version($t); }
    public function test_cross_tenant_question_rejected(): void { $this->activate(); $v=$this->version($this->template()); $this->activate(); $this->expectException(QueryException::class); $this->question($v); }
    public function test_duplicate_template_code_rejected(): void { $this->activate(); $this->template(); $this->expectException(QueryException::class); $this->template(); }
    public function test_duplicate_version_rejected(): void { $this->activate(); $t=$this->template(); $this->version($t); $this->expectException(QueryException::class); $this->version($t); }
    public function test_duplicate_question_key_rejected(): void { $this->activate(); $v=$this->version($this->template()); $this->question($v); $this->expectException(QueryException::class); $this->question($v,'condition',2); }
    public function test_duplicate_position_rejected(): void { $this->activate(); $v=$this->version($this->template()); $this->question($v); $this->expectException(QueryException::class); $this->question($v,'other'); }
    public function test_referenced_version_cannot_be_deleted(): void { $this->activate(); $v=$this->version($this->template()); $this->question($v); $this->expectException(QueryException::class); $v->delete(); }
    public function test_missing_context_denied(): void { $this->expectException(AuthorizationException::class); InspectionTemplate::query()->count(); }
    public function test_guarded_fields_and_stale_write(): void { foreach ([InspectionTemplate::class,InspectionTemplateVersion::class,InspectionQuestion::class] as $class) $this->assertFalse((new $class)->isFillable('tenant_id')); $this->assertFalse((new InspectionTemplateVersion)->isFillable('status')); $this->activate(); $t=$this->template(); $this->activate(); $this->expectException(AuthorizationException::class); $t->update(['name'=>'Invalid']); }
}
