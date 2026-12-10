<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class InspectionTemplateLifecycleTest extends TestCase {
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
    public function test_publish(): void { $this->activate(); $v=$this->version($this->template()); $this->question($v); $this->assertSame('published',$this->service()->publish($v)->status); $this->assertNotNull($v->fresh()->published_at); }
    public function test_empty_publish_denied(): void { $this->activate(); $v=$this->version($this->template()); $this->expectException(\Illuminate\Validation\ValidationException::class); $this->service()->publish($v); }
    public function test_clone(): void { $this->activate(); $v=$this->version($this->template()); $q=$this->question($v); $this->service()->publish($v); $n=$this->service()->cloneVersion($v); $this->assertSame(2,$n->version); $this->assertSame('draft',$n->status); $this->assertSame($q->config,$n->questions()->first()->config); $this->assertNotSame($q->id,$n->questions()->first()->id); }
    public function test_archive(): void { $this->activate(); $v=$this->version($this->template()); $this->question($v); $this->service()->publish($v); $this->assertSame('archived',$this->service()->archive($v)->status); }
    public function test_stale_question_locked(): void { $this->activate(); $v=$this->version($this->template()); $q=$this->question($v); $this->service()->publish($v); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $q->update(['label'=>'Changed']); }
    public function test_stale_version_locked(): void { $this->activate(); $v=$this->version($this->template()); $this->question($v); $this->service()->publish($v); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $v->update(['title'=>'Changed']); }
    public function test_cross_tenant_denied(): void { $this->activate(); $v=$this->version($this->template()); $this->activate(); $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class); $this->service()->publish($v); }
}
