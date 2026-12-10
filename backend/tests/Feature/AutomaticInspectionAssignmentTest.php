<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class AutomaticInspectionAssignmentTest extends TestCase {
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
    public function test_equal_distribution_preserves_existing(): void {
      [$task,$m]=$this->ready(); $s=$task->schedule; $other=TenantMembership::factory()->create(['tenant_id'=>$s->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);
      $second=\App\Models\InspectionTask::create(['schedule_id'=>$s->id,'asset_id'=>$task->asset_id,'version_id'=>$task->version_id,'due_at'=>'2027-01-10 00:00:00']);
      $svc=app(\App\Services\AutomaticInspectionAssignment::class); $counts=$svc->distribute([$task->id,$second->id],[$m->user_id,$other->user_id],'equal'); $this->assertSame([1,1],array_values($counts));
      $this->expectException(\Illuminate\Validation\ValidationException::class);$svc->distribute([$task->id],[$other->user_id],'equal');
    }
    public function test_recurring_default_and_revocation(): void {
      [$v,$t,$a,$asset]=$this->fixture();$s=$this->schedule($a);$this->link($s,$asset);$m=TenantMembership::factory()->create(['tenant_id'=>$s->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);$s->default_inspector_id=$m->user_id;$s->saveOrFail();
      $this->generate($s);$this->assertSame($m->user_id,(int)\App\Models\InspectionTask::query()->firstOrFail()->assigned_user_id);
      $m->status=\App\Enums\MembershipStatus::Inactive;$m->saveOrFail();$this->generate($s,'2027-01-10T00:00:00Z');$this->assertSame(1,\App\Models\InspectionTask::query()->whereNull('assigned_user_id')->count());
    }
    public function test_foreign_inspector_rejected(): void {[$task,$m]=$this->ready();$foreign=TenantMembership::factory()->create(['role'=>\App\Enums\TenantRole::Inspector]);$this->expectException(\Illuminate\Validation\ValidationException::class);app(\App\Services\AutomaticInspectionAssignment::class)->distribute([$task->id],[$foreign->user_id],'equal');}
}
