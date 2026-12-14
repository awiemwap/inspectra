<?php
namespace Tests\Feature;

use App\Models\{User,TenantMembership,Site,Building,Floor,Area,AssetCategory,AssetType,Asset,InspectionTemplate,InspectionTemplateVersion,InspectionQuestion,InspectionAssignment};
use App\Services\{HomeDashboard,InspectionTemplateLifecycle,ManualInspectionTasks};
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\{Artisan,DB};
use Tests\TestCase;

final class HomeDashboardTest extends TestCase
{
    protected function setUp(): void {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());
        config(['inspectra-commercial.enforce'=>false,'inspectra-commercial.quota_enforce'=>false]);
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-14 10:00:00','UTC'));
    }
    protected function tearDown(): void {app(TenantContext::class)->clear();$this->travelBack();parent::tearDown();}
    private function member(TenantMembership $m): void {$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);}
    private function fixture(string $prefix='A'): array {
        $owner=TenantMembership::factory()->create(['role'=>'owner']);$this->member($owner);
        $one=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'inspector']);
        $two=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'inspector']);
        $site=Site::create(['code'=>'S','name'=>'Site']);$b=Building::create(['site_id'=>$site->id,'code'=>'B','name'=>'Building']);
        $f=Floor::create(['building_id'=>$b->id,'code'=>'F','name'=>'Floor']);$r=Area::create(['floor_id'=>$f->id,'code'=>'R','name'=>'Area']);
        $cat=AssetCategory::create(['code'=>'C','name'=>'Safety']);$ty=AssetType::create(['asset_category_id'=>$cat->id,'code'=>'T','name'=>'APAR']);
        $a=Asset::create(['asset_type_id'=>$ty->id,'area_id'=>$r->id,'code'=>$prefix.'1','name'=>$prefix.' assigned one']);
        $b=Asset::create(['asset_type_id'=>$ty->id,'area_id'=>$r->id,'code'=>$prefix.'2','name'=>$prefix.' assigned two']);
        $t=InspectionTemplate::create(['code'=>'T','name'=>'APAR']);$v=InspectionTemplateVersion::create(['template_id'=>$t->id,'version'=>1,'title'=>'APAR']);
        InspectionQuestion::create(['version_id'=>$v->id,'key'=>'condition','label'=>'Condition','type'=>'pass_fail_na','position'=>1,'config'=>['allow_na'=>true]]);
        $v=app(InspectionTemplateLifecycle::class)->publish($v);$assignment=InspectionAssignment::create(['asset_type_id'=>$ty->id,'version_id'=>$v->id]);
        $tasks=app(ManualInspectionTasks::class);
        $tasks->create(['asset_id'=>$a->id,'assignment_id'=>$assignment->id,'due_date'=>'2026-12-13','priority'=>'normal','assigned_user_id'=>$one->user_id]);
        $tasks->create(['asset_id'=>$b->id,'assignment_id'=>$assignment->id,'due_date'=>'2026-12-15','priority'=>'normal','assigned_user_id'=>$two->user_id]);
        return [$owner,$one,$two];
    }
    private function metrics(): array {return array_column(app(HomeDashboard::class)->tenant()['metrics'],'value','key');}
    public function test_manager_counts_tenant_not_foreign_and_inspector_only_assigned_tasks(): void {
        [$owner,$one]=$this->fixture('LOCAL');$this->fixture('FOREIGN');$this->member($owner);
        $m=$this->metrics();$this->assertSame(2,$m['assets']);$this->assertSame(2,$m['pending']);$this->assertSame(1,$m['overdue']);$this->assertSame(3,$m['members']);
        $this->member($one);$m=$this->metrics();$this->assertSame(1,$m['pending']);$this->assertSame(1,$m['overdue']);$this->assertArrayNotHasKey('members',$m);
        $recent=app(HomeDashboard::class)->tenant()['recent'];$this->assertSame(['LOCAL assigned one'],array_column($recent,'name'));
    }
    public function test_home_page_renders_for_owner_inspector_and_viewer_with_scoped_data(): void {
        [$owner,$one]=$this->fixture('LOCAL');$path='/app/'.$owner->tenant_id;
        $viewer=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'viewer']);
        $this->actingAs($owner->user)->get($path)->assertOk()->assertSee('data-metric="members"',false)->assertSee('LOCAL assigned two');
        $this->actingAs($one->user)->get($path)->assertOk()->assertSee('data-metric="pending"',false)->assertSee('LOCAL assigned one')->assertDontSee('LOCAL assigned two')->assertDontSee('data-metric="members"',false);
        $this->actingAs($viewer->user)->get($path)->assertOk()->assertSee('data-metric="assets"',false)->assertDontSee('data-metric="members"',false);
        $this->get($path.'/kpi-dashboard')->assertForbidden();
    }
    public function test_dashboard_basic_gate_suppresses_all_metrics_when_unmapped_enforcement(): void {
        [$owner]=$this->fixture();$this->member($owner);config(['inspectra-commercial.enforce'=>true]);
        $data=app(HomeDashboard::class)->tenant();$this->assertFalse($data['enabled']);$this->assertSame([],$data['metrics']);$this->assertSame([],$data['recent']);
    }
    public function test_platform_is_super_admin_only_and_shows_real_aggregates(): void {
        [$owner]=$this->fixture();$admin=User::factory()->create();$admin->forceFill(['is_super_admin'=>true])->save();app(TenantContext::class)->clear();
        $this->actingAs($admin);$m=array_column(app(HomeDashboard::class)->platform()['metrics'],'value','key');
        $this->assertSame(1,$m['active_tenants']);$this->assertSame(1,$m['total_tenants']);$this->assertSame(0,$m['billing_review']);
        $this->get('/admin')->assertOk()->assertSee('data-metric="total_tenants"',false);
        $this->actingAs($owner->user)->get('/admin')->assertForbidden();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);app(HomeDashboard::class)->platform();
    }
    public function test_task_resource_keeps_all_named_actions_in_native_group(): void {
        $source=file_get_contents(app_path('Filament/Tenant/Resources/InspectionTaskResource.php'));
        $this->assertStringContainsString('recordActions([ActionGroup::make([',$source);
        foreach(['history','reviewInspection','startInspection','editDetails','cancelTask','assign'] as $name)$this->assertStringContainsString("Action::make('$name')",$source);
        foreach(['autoDistribute','bulkAssign','bulkUnassign','bulkCancel'] as $name)$this->assertStringContainsString("BulkAction::make('$name')",$source);
        $this->assertStringContainsString('inspectra-task-row-actions',$source);
    }
}
