<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class SchedulingFoundationTest extends TestCase {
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
    private function schedule($a) { return \App\Models\InspectionSchedule::create(['inspection_assignment_id'=>$a->id,'code'=>'MONTH','name'=>'Monthly','frequency'=>'monthly','timezone'=>'Asia/Jakarta','start_date'=>'2026-12-10']); }
    private function link($s,$asset) { return \App\Models\ScheduleAsset::create(['schedule_id'=>$s->id,'asset_id'=>$asset->id]); }
    private function task($s,$asset,$v) { return \App\Models\InspectionTask::create(['schedule_id'=>$s->id,'asset_id'=>$asset->id,'version_id'=>$v->id,'due_at'=>'2026-12-10 00:00:00']); }
    public function test_schedule_and_task(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->link($s,$asset); $task=$this->task($s,$asset,$v); $this->assertSame('pending',$task->status); $this->assertSame($v->id,$task->version->id); $this->assertCount(1,$s->scheduleAssets); }
    public function test_duplicate_occurrence(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->link($s,$asset); $this->task($s,$asset,$v); $this->expectException(QueryException::class); $this->task($s,$asset,$v); }
    public function test_duplicate_link(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->link($s,$asset); $this->expectException(QueryException::class); $this->link($s,$asset); }
    public function test_unlinked_asset_denied(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->task($s,$asset,$v); }
    public function test_disabled_schedule_denied(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->link($s,$asset); $s->update(['is_active'=>false]); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->task($s,$asset,$v); }
    public function test_wrong_type_denied(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $other=\App\Models\AssetType::create(['asset_category_id'=>$t->asset_category_id,'code'=>'OTHER','name'=>'Other']); $asset->update(['asset_type_id'=>$other->id]); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->link($s,$asset); }
    public function test_tenant_isolation(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->activate(); $this->assertCount(0,\App\Models\InspectionSchedule::all()); $this->expectException(QueryException::class); DB::table('schedule_assets')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>app(TenantContext::class)->id(),'schedule_id'=>$s->id,'asset_id'=>$asset->id]); }
    public function test_archived_version_denied(): void { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->link($s,$asset); $this->service()->archive($v); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->task($s,$asset,$v); }
}
