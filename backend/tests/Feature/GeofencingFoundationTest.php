<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class GeofencingFoundationTest extends TestCase {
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
    private function loginInspector($m): void { $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); }
    private function lifecycle() { return app(\App\Services\InspectionExecutionLifecycle::class); }
    private function fence($asset, array $extra=[]): \App\Models\LocationGeofence { return \App\Models\LocationGeofence::create($extra+['asset_id'=>$asset->id,'latitude'=>-7.8,'longitude'=>112.0,'radius_meters'=>50,'max_accuracy_meters'=>30]); }
    private function sample(array $extra=[]): array { return $extra+['latitude'=>-7.8,'longitude'=>112.0,'accuracy_meters'=>10,'captured_at'=>now('UTC')->toIso8601String()]; }
    public function test_distance(): void { $d=app(\App\Services\GeofenceDistance::class); $this->assertSame(0.0,$d->meters(0,0,0,0)); $this->assertEqualsWithDelta(111195,$d->meters(0,0,0,1),2); }
    public function test_hierarchy(): void { [$v,$t,$a,$asset]=$this->fixture(); $site=$asset->area->floor->building->site; $g=$this->fence($asset,['asset_id'=>null,'site_id'=>$site->id]); $r=app(\App\Services\GeofenceResolver::class); $this->assertSame($g->id,$r->resolve($asset->id)->id); $specific=$this->fence($asset); $this->assertSame($specific->id,$r->resolve($asset->id)->id); $specific->update(['is_active'=>false]); $this->assertSame($g->id,$r->resolve($asset->id)->id); }
    public function test_invalid_target(): void { [$v,$t,$a,$asset]=$this->fixture(); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->fence($asset,['area_id'=>$asset->area_id]); }
    public function test_allowed_and_denied_audit(): void { [$task,$m]=$this->ready(); $this->fence(\App\Models\Asset::findOrFail($task->asset_id)); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); $svc=app(\App\Services\InspectionLocationValidation::class); foreach([[[],null],[['accuracy_meters'=>40],'poor_accuracy'],[['latitude'=>-7.79],'outside_geofence'],[['is_mock_location'=>true],'mock_location'],[['captured_at'=>'2020-01-01T00:00:00Z'],'stale_sample'],[['latitude'=>91],'invalid_sample']] as [$extra,$reason]) { $e=$svc->record($task->id,'start',$this->sample($extra)); $this->assertSame($reason,$e->rejection_reason); $this->assertSame($reason?'denied':'allowed',$e->validation_result); } $this->assertSame(6,\App\Models\InspectionLocationEvent::count()); $this->assertSame('pending',$task->fresh()->status); }
    public function test_missing_geofence(): void { [$task,$m]=$this->ready(); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); $e=app(\App\Services\InspectionLocationValidation::class)->record($task->id,'start',$this->sample()); $this->assertSame('geofence_missing',$e->rejection_reason); }
    public function test_unassigned_denied(): void { [$task,$m]=$this->ready(); $this->loginInspector($m); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); app(\App\Services\InspectionLocationValidation::class)->record($task->id,'start',$this->sample()); }
    public function test_cross_tenant_target_denied(): void { [$v,$t,$a,$asset]=$this->fixture(); $this->activate(); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->fence($asset); }
    public function test_audit_immutable(): void { [$task,$m]=$this->ready(); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); $e=app(\App\Services\InspectionLocationValidation::class)->record($task->id,'start',$this->sample()); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $e->delete(); }
}
