<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class BulkInspectionTasksTest extends TestCase {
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
    private function generate($s,$until='2026-12-10T00:00:00Z',$limit=30) {return app(\App\Services\InspectionTaskGenerator::class)->run($s->id,new \DateTimeImmutable($until),$limit);}
    private function ready(): array { [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a);$this->link($s,$asset);return [$this->task($s,$asset,$v),TenantMembership::factory()->create(['tenant_id'=>$s->tenant_id,'role'=>\App\Enums\TenantRole::Inspector])]; }
    public function test_bulk_create_assign_unassign_cancel(): void {
      [$v,$t,$a,$asset]=$this->fixture(); $other=\App\Models\Asset::create(['asset_type_id'=>$t->id,'area_id'=>$asset->area_id,'code'=>'B','name'=>'Other']);
      $svc=app(\App\Services\BulkInspectionTasks::class); $this->assertSame(2,$svc->create([$asset->id,$other->id],['assignment_id'=>$a->id,'due_date'=>'2026-12-10','priority'=>'normal']));
      $ids=\App\Models\InspectionTask::query()->pluck('id')->all(); $m=TenantMembership::factory()->create(['tenant_id'=>$asset->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);
      $this->assertSame(2,$svc->assign($ids,$m->user_id)); $this->assertSame(2,\App\Models\InspectionTask::query()->where('assigned_user_id',$m->user_id)->count());
      $this->assertSame(2,$svc->assign($ids,null)); $this->assertSame(2,$svc->cancel($ids,'Test'));
    }
    public function test_bulk_failure_rolls_back(): void {
      [$task,$m]=$this->ready(); $svc=app(\App\Services\BulkInspectionTasks::class);
      try {$svc->assign([$task->id,'zzzzzzzzzzzzzzzzzzzzzzzzzz'],$m->user_id); $this->fail('Expected missing task');} catch(\Illuminate\Database\Eloquent\ModelNotFoundException $e) {}
      $this->assertNull($task->fresh()->assigned_user_id);
    }
    public function test_inspector_cannot_bulk_assign(): void {[$task,$m]=$this->ready();$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);$this->expectException(AuthorizationException::class);app(\App\Services\BulkInspectionTasks::class)->assign([$task->id],$m->user_id);}
    public function test_bulk_scheduled_recovery_and_duplicate_rollback(): void {
      [$v,$t,$a,$asset]=$this->fixture(); $s=$this->schedule($a); $this->link($s,$asset);
      $other=\App\Models\Asset::create(['asset_type_id'=>$t->id,'area_id'=>$asset->area_id,'code'=>'B','name'=>'Other']); $this->link($s,$other);
      $svc=app(\App\Services\BulkInspectionTasks::class);
      $data=['schedule_id'=>$s->id,'due_date'=>'2027-01-10','priority'=>'normal'];
      $this->assertSame(1,$svc->create([$other->id],$data));
      try { $svc->create([$asset->id,$other->id],$data); $this->fail('Expected duplicate'); } catch (\Illuminate\Validation\ValidationException $e) {}
      $this->assertSame(1,\App\Models\InspectionTask::query()->count());
      $this->assertSame(1,$svc->create([$asset->id],$data));
      $this->assertSame(2,\App\Models\InspectionTask::query()->where('due_at','2027-01-09 17:00:00')->count());
    }
}
