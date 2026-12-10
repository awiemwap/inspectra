<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class InspectionExecutionFoundationTest extends TestCase {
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
    private function extra($task, string $date) { return \App\Models\InspectionTask::create(['schedule_id'=>$task->schedule_id,'asset_id'=>$task->asset_id,'version_id'=>$task->version_id,'due_at'=>$date]); }
    private function executionRow($task,$m): array {
      return ['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$task->tenant_id,'task_id'=>$task->id,'version_id'=>$task->version_id,'inspector_id'=>$m->user_id,'template_snapshot'=>json_encode(['title'=>'Monthly APAR']),'started_at'=>'2026-12-10 00:00:00'];
    }
    public function test_execution_schema_and_relationships(): void {
      [$task,$m]=$this->ready(); $row=$this->executionRow($task,$m); DB::table('inspection_executions')->insert($row);
      $e=\App\Models\InspectionExecution::findOrFail($row['id']);
      $this->assertSame($task->id,$e->task->id); $this->assertSame('Monthly APAR',$e->template_snapshot['title']);
      $q=$task->version->questions()->firstOrFail();
      DB::table('inspection_answers')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$task->tenant_id,'execution_id'=>$e->id,'question_id'=>$q->id,'version_id'=>$task->version_id,'value'=>json_encode('pass')]);
      $this->assertSame('pass',$e->answers()->firstOrFail()->value);
    }
    public function test_duplicate_execution_rejected(): void {
      [$task,$m]=$this->ready(); $row=$this->executionRow($task,$m); DB::table('inspection_executions')->insert($row);
      $row['id']=(string)\Illuminate\Support\Str::ulid(); $this->expectException(QueryException::class); DB::table('inspection_executions')->insert($row);
    }
    public function test_cross_tenant_task_rejected_by_database(): void {
      [$task,$m]=$this->ready(); $row=$this->executionRow($task,$m); $other=TenantMembership::factory()->create(); $row['tenant_id']=$other->tenant_id;
      $this->expectException(QueryException::class); DB::table('inspection_executions')->insert($row);
    }
    public function test_execution_scope_isolated(): void {
      [$task,$m]=$this->ready(); DB::table('inspection_executions')->insert($this->executionRow($task,$m)); $this->activate();
      $this->assertSame(0,\App\Models\InspectionExecution::count());
    }
    public function test_execution_write_disabled(): void {
      [$task,$m]=$this->ready(); $e=new \App\Models\InspectionExecution(); $e->forceFill($this->executionRow($task,$m));
      $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $e->saveOrFail();
    }
    public function test_answer_write_disabled(): void {
      $this->activate(); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); (new \App\Models\InspectionAnswer())->saveOrFail();
    }
    public function test_wrong_question_version_rejected(): void {
      [$task,$m]=$this->ready(); $row=$this->executionRow($task,$m); DB::table('inspection_executions')->insert($row);
      $v=InspectionTemplateVersion::create(['template_id'=>$task->version->template_id,'version'=>2,'title'=>'Other']); $q=$this->question($v);
      $this->expectException(QueryException::class); DB::table('inspection_answers')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$task->tenant_id,'execution_id'=>$row['id'],'question_id'=>$q->id,'version_id'=>$task->version_id]);
    }
}
