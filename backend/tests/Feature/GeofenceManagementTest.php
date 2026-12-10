<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class GeofenceManagementTest extends TestCase {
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
    public function test_create_edit_disable(): void {[$v,$t,$a,$asset]=$this->fixture();$r=\App\Filament\Tenant\Resources\LocationGeofenceResource::class;$data=['level'=>'asset_id','asset_id'=>$asset->id,'latitude'=>-7.8,'longitude'=>112,'radius_meters'=>50,'max_accuracy_meters'=>30,'is_active'=>true];$g=$r::persist($data);$this->assertSame($asset->id,$g->asset_id);$g=$r::persist(array_replace($data,['radius_meters'=>100,'is_active'=>false]),$g);$this->assertSame(100,$g->radius_meters);$this->assertFalse($g->is_active);}
    public function test_duplicate_rejected(): void {[$v,$t,$a,$asset]=$this->fixture();$this->fence($asset);$this->expectException(\Illuminate\Validation\ValidationException::class);\App\Filament\Tenant\Resources\LocationGeofenceResource::persist(['level'=>'asset_id','asset_id'=>$asset->id,'latitude'=>0,'longitude'=>0,'radius_meters'=>50,'max_accuracy_meters'=>30,'is_active'=>true]);}
    public function test_foreign_target_rejected(): void {[$v,$t,$a,$asset]=$this->fixture();$this->activate();$this->expectException(\Illuminate\Validation\ValidationException::class);\App\Filament\Tenant\Resources\LocationGeofenceResource::persist(['level'=>'asset_id','asset_id'=>$asset->id,'latitude'=>0,'longitude'=>0,'radius_meters'=>50,'max_accuracy_meters'=>30,'is_active'=>true]);}
    public function test_inspector_denied(): void {[$task,$m]=$this->ready();$this->loginInspector($m);$r=\App\Filament\Tenant\Resources\LocationGeofenceResource::class;$this->assertFalse($r::canViewAny());$this->expectException(AuthorizationException::class);$r::persist([]);}
}
