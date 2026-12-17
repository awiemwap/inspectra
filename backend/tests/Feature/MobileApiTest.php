<?php
namespace Tests\Feature;

use App\Models\{User,Tenant,TenantMembership,InspectionTemplate,InspectionTemplateVersion,InspectionQuestion,Asset,AssetCategory,AssetType,Site,Building,Floor,Area,InspectionAssignment,InspectionSchedule,ScheduleAsset,InspectionTask,LocationGeofence};
use App\Services\{InspectionTemplateLifecycle,InspectionTaskAssignment,AssetQrService};
use App\Services\Saas\{PlanCatalog,SaasRegistry,TenantSubscriptionCatalog};
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Support\Str;
use Tests\TestCase;

final class MobileApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:00:00','UTC'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:00:00','UTC'));
        config(['inspectra-field.push_enabled'=>false,'inspectra-api.enabled'=>true,'inspectra-commercial.enforce'=>false,'inspectra-commercial.quota_enforce'=>false,'inspectra-commercial.storage_enforce'=>false]);
    }
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();$this->travelBack();app(TenantContext::class)->clear();parent::tearDown();
    }
    private function asMember(TenantMembership $m): void
    {
        $this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);
    }
    private function fixture(string $role='inspector',bool $api=true,bool $mapped=true,array $off=[],int $storage=10000000): array
    {
        $admin=User::factory()->create();$admin->forceFill(['is_super_admin'=>true])->save();$this->actingAs($admin);
        $t=Tenant::factory()->create();
        if($mapped){
            $p=app(PlanCatalog::class);$v=$p->create('api-'.strtolower((string)Str::ulid()),'API test','Create');
            $d=app(SaasRegistry::class)->editor($v['settings']);$d['billing_interval']='monthly';$d['price_minor']=1000;
            foreach($d['features'] as &$f)$f['enabled']=!in_array($f['key'],$off,true)&&($f['key']!=='api.external'||$api);unset($f);
            foreach($d['quotas'] as &$q)$q['limit']=$q['key']==='storage.bytes'?$storage:100;unset($q);
            $v=$p->save($v['plan_id'],$v['id'],$v['edit_revision'],$d,'Save');
            $v=$p->publish($v['plan_id'],$v['id'],$v['edit_revision'],'Publish');
            $c=app(TenantSubscriptionCatalog::class);$preview=$c->previewAssignment($t->id,$v['id'],'2026-12-01 00:00:00','2027-01-01 00:00:00','2027-01-03 00:00:00');
            $c->assign($t->id,$v['id'],'2026-12-01 00:00:00','2027-01-01 00:00:00','2027-01-03 00:00:00','Map',$preview['assignment']);
        }
        $owner=TenantMembership::factory()->create(['tenant_id'=>$t->id,'role'=>'owner']);
        $m=$role==='owner'?$owner:TenantMembership::factory()->create(['tenant_id'=>$t->id,'role'=>$role]);
        return [$t,$m,$owner];
    }
    private function login(TenantMembership $m,array $extra=[]): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/v1/auth/login',$extra+['email'=>$m->user->email,'password'=>'password','device_name'=>'Android UAT','tenant_id'=>$m->tenant_id]);
    }
    private function token(TenantMembership $m): string {return $this->login($m)->assertOk()->json('data.access_token');}
    private function requestApi(string $method,string $path,string $token,array $d=[]): \Illuminate\Testing\TestResponse
    {
        return $this->json($method,'/api/v1'.$path,$d,['Authorization'=>'Bearer '.$token]);
    }
    private function path(TenantMembership $m,string $suffix=''): string {return '/tenants/'.$m->tenant_id.$suffix;}
    private function taskFixture(bool $withPhoto=false,int $storage=10000000,array $off=[]): array
    {
        [$t,$m,$owner]=$this->fixture('inspector',true,true,$off,$storage);$this->asMember($owner);
        $template=InspectionTemplate::create(['code'=>'APAR','name'=>'Monthly APAR']);
        $version=InspectionTemplateVersion::create(['template_id'=>$template->id,'version'=>1,'title'=>'Monthly APAR']);
        $question=InspectionQuestion::create(['version_id'=>$version->id,'key'=>'condition','label'=>'Condition','type'=>'pass_fail_na','position'=>1,'config'=>['allow_na'=>true]]);
        $photo=$withPhoto?InspectionQuestion::create(['version_id'=>$version->id,'key'=>'photo','label'=>'Photo','type'=>'photo','position'=>2,'config'=>[],'is_required'=>false]):null;
        $version=app(InspectionTemplateLifecycle::class)->publish($version);
        $category=AssetCategory::create(['code'=>'FIRE','name'=>'Fire']);$type=AssetType::create(['asset_category_id'=>$category->id,'code'=>'DCP','name'=>'DCP']);
        $site=Site::create(['code'=>'S','name'=>'Site']);$building=Building::create(['site_id'=>$site->id,'code'=>'B','name'=>'Building']);
        $floor=Floor::create(['building_id'=>$building->id,'code'=>'F','name'=>'Floor']);$area=Area::create(['floor_id'=>$floor->id,'code'=>'A','name'=>'Area']);
        $asset=Asset::create(['asset_type_id'=>$type->id,'area_id'=>$area->id,'code'=>'A','name'=>'Asset']);
        $assignment=InspectionAssignment::create(['asset_type_id'=>$type->id,'version_id'=>$version->id]);
        $schedule=InspectionSchedule::create(['inspection_assignment_id'=>$assignment->id,'code'=>'MONTH','name'=>'Monthly','frequency'=>'monthly','timezone'=>'Asia/Jakarta','start_date'=>'2026-12-10']);
        ScheduleAsset::create(['schedule_id'=>$schedule->id,'asset_id'=>$asset->id]);
        $task=InspectionTask::create(['schedule_id'=>$schedule->id,'asset_id'=>$asset->id,'version_id'=>$version->id,'due_at'=>'2026-12-10 00:00:00']);
        app(InspectionTaskAssignment::class)->assign($task->id,$m->user_id);
        $qr='inspectra:v1:'.app(AssetQrService::class)->issue($asset)->token;
        LocationGeofence::create(['asset_id'=>$asset->id,'latitude'=>-7.8,'longitude'=>112,'radius_meters'=>50,'max_accuracy_meters'=>30]);
        return [$m,$owner,$task,$qr,$question,$photo,$asset,$schedule];
    }
    private function sample(array $extra=[]): array {return $extra+['latitude'=>-7.8,'longitude'=>112,'accuracy_meters'=>10,'captured_at'=>now('UTC')->toIso8601String()];}
    private function startPayload(string $qr,array $extra=[]): array {return $extra+['operation_id'=>(string)Str::uuid(),'sample'=>$this->sample(),'qr'=>$qr];}
    private function started(bool $photo=false,int $storage=10000000): array
    {
        [$m,$owner,$task,$qr,$q,$p]=$this->taskFixture($photo,$storage);$token=$this->token($m);
        $e=$this->requestApi('POST',$this->path($m,'/tasks/'.$task->id.'/start'),$token,$this->startPayload($qr))->assertOk()->json('data.execution_id');
        $path=$this->path($m,'/executions/'.$e);
        $rev=$this->requestApi('GET',$path,$token)->assertOk()->json('data.revision');
        return [$m,$owner,$task,$qr,$q,$p,$token,$e,$path,$rev];
    }

    public function test_api_disabled_by_default_path_fails_closed(): void
    {
        [, $m]=$this->fixture();config(['inspectra-api.enabled'=>false]);
        $this->login($m)->assertStatus(503)->assertJsonPath('error.code','api_disabled');
    }
    public function test_invalid_credentials_generic(): void
    {
        [, $m]=$this->fixture();
        $this->login($m,['password'=>'wrong'])->assertUnauthorized()->assertJsonPath('error.code','invalid_credentials');
        $this->assertDatabaseCount('mobile_api_tokens',0);
    }
    public function test_unverified_trial_account_denied(): void
    {
        [, $m]=$this->fixture();$m->user->forceFill(['email_verified_at'=>null,'trial_verification_required'=>true])->save();
        $this->login($m)->assertForbidden()->assertJsonPath('error.code','email_verification_required');
    }
    public function test_unmapped_tenant_and_disabled_api_feature_denied_even_web_preview(): void
    {
        [, $m]=$this->fixture('inspector',true,false);$this->login($m)->assertForbidden();
        [, $n]=$this->fixture('inspector',false);$this->login($n)->assertForbidden();
        $this->assertDatabaseCount('mobile_api_tokens',0);
    }
    public function test_token_hashed_scope_and_no_store(): void
    {
        [, $m]=$this->fixture();$response=$this->login($m)->assertOk();
        $token=$response->json('data.access_token');$row=DB::table('mobile_api_tokens')->first();
        $this->assertSame(hash('sha256',$token),$row->token_hash);$this->assertNotSame($token,$row->token_hash);
        $this->requestApi('GET','/me',$token)->assertOk()->assertJsonPath('data.tenant.id',$m->tenant_id)->assertJsonPath('data.tenant.role','inspector');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
    }
    public function test_web_session_alone_is_not_api_authentication(): void
    {
        [, $m]=$this->fixture();$this->asMember($m);
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }
    public function test_unknown_bearer_and_expired_bearer_denied(): void
    {
        [, $m]=$this->fixture();$token=$this->token($m);
        $this->requestApi('GET','/me','inspectra_'.str_repeat('0',64))->assertUnauthorized();
        DB::table('mobile_api_tokens')->update(['expires_at'=>'2026-12-14 04:59:59']);
        $this->requestApi('GET','/me',$token)->assertUnauthorized();
    }
    public function test_other_tenant_path_concealed_even_if_account_has_membership(): void
    {
        [, $m]=$this->fixture();[$other]=$this->fixture();TenantMembership::factory()->create(['tenant_id'=>$other->id,'user_id'=>$m->user_id,'role'=>'inspector']);
        $token=$this->token($m);
        $this->requestApi('GET','/tenants/'.$other->id.'/assets',$token)->assertNotFound();
        $this->requestApi('GET','/tenants',$token)->assertOk()->assertJsonCount(1,'data');
    }
    public function test_multiple_tenants_require_explicit_selection(): void
    {
        [, $m]=$this->fixture();[$t]=$this->fixture();TenantMembership::factory()->create(['tenant_id'=>$t->id,'user_id'=>$m->user_id,'role'=>'inspector']);
        $this->login($m,['tenant_id'=>null])->assertStatus(409)->assertJsonPath('error.code','tenant_selection_required')->assertJsonCount(2,'error.details.tenants');
        $this->assertDatabaseCount('mobile_api_tokens',0);
    }
    public function test_logout_revokes_current_token_only(): void
    {
        [, $m]=$this->fixture();$a=$this->token($m);$b=$this->token($m);
        $this->requestApi('POST','/auth/logout',$a)->assertOk();
        $this->requestApi('GET','/me',$a)->assertUnauthorized();$this->requestApi('GET','/me',$b)->assertOk();
    }
    public function test_device_list_and_revoke_other_device(): void
    {
        [, $m]=$this->fixture();$a=$this->token($m);$b=$this->login($m)->assertOk();
        $this->requestApi('GET','/auth/devices',$a)->assertOk()->assertJsonCount(2,'data')->assertJsonMissingPath('data.0.token_hash');
        $this->requestApi('DELETE','/auth/devices/'.$b->json('data.token_id'),$a)->assertOk();
        $this->requestApi('GET','/me',$b->json('data.access_token'))->assertUnauthorized();
    }
    public function test_device_revoke_cannot_target_another_user(): void
    {
        [, $a]=$this->fixture();[, $b]=$this->fixture();$token=$this->token($a);$other=$this->login($b)->assertOk();
        $this->requestApi('DELETE','/auth/devices/'.$other->json('data.token_id'),$token)->assertNotFound();
    }
    public function test_password_change_invalidates_token(): void
    {
        [, $m]=$this->fixture();$token=$this->token($m);$m->user->forceFill(['password'=>'changed-password'])->save();
        $this->requestApi('GET','/me',$token)->assertUnauthorized();
    }
    public function test_membership_revoked_then_reactivated_does_not_resurrect_token(): void
    {
        [, $m]=$this->fixture();$token=$this->token($m);$m->forceFill(['status'=>'inactive'])->save();$m->forceFill(['status'=>'active'])->save();
        $this->requestApi('GET','/me',$token)->assertUnauthorized();
        $this->assertNotNull(DB::table('mobile_api_tokens')->value('revoked_at'));
    }
    public function test_api_access_rechecked_after_subscription_suspended(): void
    {
        [, $m]=$this->fixture();$token=$this->token($m);
        DB::table('tenant_subscriptions')->where('tenant_id',$m->tenant_id)->update(['state'=>'suspended']);
        $this->requestApi('GET','/me',$token)->assertForbidden();
        $this->requestApi('POST','/auth/logout',$token)->assertOk();
    }
    public function test_asset_feature_checked_even_if_web_enforcement_disabled(): void
    {
        [, $m]=$this->fixture('viewer',true,true,['assets.core','inspections.templates','inspections.scheduling','inspections.execute','inspections.qr','inspections.geofence','findings.risk','findings.corrective','work_orders.core','work_orders.sla']);
        $token=$this->token($m);$this->requestApi('GET',$this->path($m,'/assets'),$token)->assertForbidden();
    }
    public function test_asset_and_qr_endpoint_and_pagination(): void
    {
        [$m,,$task,$qr]=$this->taskFixture();$token=$this->token($m);
        $this->requestApi('GET',$this->path($m,'/assets?per_page=1'),$token)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$task->asset_id);
        $this->requestApi('POST',$this->path($m,'/qr/resolve'),$token,['qr'=>$qr])->assertOk()->assertJsonPath('data.id',$task->asset_id);
        $this->requestApi('GET',$this->path($m,'/assets?per_page=1000'),$token)->assertUnprocessable();
    }
    public function test_asset_profile_details_and_expiry_use_tenant_asset_attributes(): void
    {
        [$m,$owner,,,,,$asset]=$this->taskFixture();$this->asMember($owner);
        $asset->type->update(['attribute_schema'=>[
            ['key'=>'expiry_date','label'=>'Expiry Date','type'=>'date','required'=>false],
            ['key'=>'capacity','label'=>'Capacity','type'=>'number','unit'=>'kg','required'=>false],
        ]]);
        $asset->update(['serial_number'=>'AP-123','attributes_data'=>['expiry_date'=>'2026-12-20','capacity'=>6,'unknown'=>'PRIVATE']]);
        $token=$this->token($m);$path=$this->path($m,'/assets/'.$asset->id.'/inspection-profile');
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonPath('data.serial_number','AP-123')
            ->assertJsonPath('data.type','DCP')->assertJsonPath('data.site','Site')->assertJsonPath('data.building','Building')
            ->assertJsonPath('data.floor','Floor')->assertJsonPath('data.area','Area')->assertJsonPath('data.expiry_date','2026-12-20')
            ->assertJsonPath('data.expiry_status','due_soon')->assertJsonCount(2,'data.attributes')->assertJsonCount(0,'data.history')
            ->assertJsonMissing(['value'=>'PRIVATE']);
        DB::table('assets')->where('id',$asset->id)->update(['attributes_data'=>json_encode(['expiry_date'=>'2026-12-01'])]);
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonPath('data.expiry_status','expired');
        DB::table('assets')->where('id',$asset->id)->update(['attributes_data'=>'{}']);
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonPath('data.expiry_date',null)->assertJsonPath('data.expiry_status','unknown');
    }
    public function test_asset_profile_tenant_scope_bearer_inactive_and_page_validation(): void
    {
        [$m,,$task]=$this->taskFixture();[$other,,$foreignTask]=$this->taskFixture();
        $token=$this->token($m);$path=$this->path($m,'/assets/'.$task->asset_id.'/inspection-profile');
        $this->getJson('/api/v1'.$path)->assertUnauthorized();
        $this->requestApi('GET',$this->path($m,'/assets/'.$foreignTask->asset_id.'/inspection-profile'),$token)->assertNotFound();
        $this->requestApi('GET',$this->path($other,'/assets/'.$foreignTask->asset_id.'/inspection-profile'),$token)->assertNotFound();
        $this->requestApi('GET',$path.'?page=1001',$token)->assertUnprocessable();
        DB::table('assets')->where('id',$task->asset_id)->update(['is_active'=>false]);
        $this->requestApi('GET',$path,$token)->assertNotFound();
    }
    public function test_asset_profile_respects_history_entitlement_without_hiding_asset(): void
    {
        [$m, , $task] = $this->taskFixture(false, 10000000, [
            'inspections.execute',
            'inspections.geofence',
            'findings.risk',
            'findings.corrective',
            'work_orders.core',
            'work_orders.sla',
        ]);
        $token=$this->token($m);
        $this->requestApi('GET',$this->path($m,'/assets/'.$task->asset_id.'/inspection-profile'),$token)
            ->assertOk()->assertJsonPath('data.history_available',false)->assertJsonCount(0,'data.history');
        $this->requestApi('GET',$this->path($m,'/follow-ups'),$token)->assertForbidden();
    }

    private function profileArchivedResult($task,$m,$owner,string $date,string $decision='approve',string $status='completed'): string
    {
        $tenant=$task->tenant_id;$e=(string)Str::ulid();$s=(string)Str::ulid();
        DB::table('inspection_tasks')->where('id',$task->id)->update(['status'=>$status]);
        DB::table('inspection_executions')->insert(['id'=>$e,'tenant_id'=>$tenant,'task_id'=>$task->id,'version_id'=>$task->version_id,'inspector_id'=>$m->user_id,'status'=>$status,'template_snapshot'=>'{"questions":[]}','started_at'=>$date,'submitted_at'=>$date,'created_at'=>$date,'updated_at'=>$date]);
        DB::table('inspection_submissions')->insert(['id'=>$s,'tenant_id'=>$tenant,'execution_id'=>$e,'revision'=>1,'inspector_id'=>$m->user_id,'summary'=>json_encode(['pass'=>2,'fail'=>1,'na'=>0,'missing'=>0,'total'=>3,'private'=>'PRIVATE SUMMARY']),'answer_manifest'=>'{}','submitted_at'=>$date]);
        DB::table('inspection_reviews')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'submission_id'=>$s,'reviewer_id'=>$owner->user_id,'decision'=>$decision,'notes'=>'PRIVATE HISTORY','reviewed_at'=>$date]);
        return $s;
    }

    public function test_asset_profile_year_history_only_latest_approved_and_paginated(): void
    {
        [$m,$owner,$task,,,,$asset]=$this->taskFixture();$this->asMember($owner);
        DB::table('tenants')->where('id',$m->tenant_id)->update(['timezone'=>'Asia/Jakarta']);
        $assignment=InspectionAssignment::query()->where('asset_type_id',$asset->asset_type_id)->firstOrFail();
        $make=function(string $day)use($asset,$m,$assignment){
            return app(\App\Services\ManualInspectionTasks::class)->create(['asset_id'=>$asset->id,'assignment_id'=>$assignment->id,'due_date'=>$day,'priority'=>'normal','assigned_user_id'=>$m->user_id]);
        };
        $this->profileArchivedResult($task,$m,$owner,'2025-12-13 17:00:00'); // inclusive local anniversary
        for($i=1;$i<=25;$i++){
            $day=sprintf('2026-11-%02d',$i);
            $this->profileArchivedResult($make($day),$m,$owner,$day.' 06:00:00');
        }
        $this->profileArchivedResult($make('2025-12-13'),$m,$owner,'2025-12-13 16:59:59');
        $this->profileArchivedResult($make('2026-12-15'),$m,$owner,'2026-12-15 06:00:00');
        $this->profileArchivedResult($make('2026-12-12'),$m,$owner,'2026-12-12 06:00:00','return','in_progress');
        $old=DB::table('inspection_submissions')->where('id',$this->profileArchivedResult($make('2026-12-11'),$m,$owner,'2026-12-11 06:00:00'))->first();
        DB::table('inspection_submissions')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$old->tenant_id,'execution_id'=>$old->execution_id,'revision'=>2,'inspector_id'=>$old->inspector_id,'summary'=>$old->summary,'answer_manifest'=>'{}','submitted_at'=>'2026-12-11 07:00:00']);
        $otherAsset=Asset::create(['asset_type_id'=>$asset->asset_type_id,'area_id'=>$asset->area_id,'code'=>'OTHER','name'=>'Other']);
        $otherTask=app(\App\Services\ManualInspectionTasks::class)->create(['asset_id'=>$otherAsset->id,'assignment_id'=>$assignment->id,'due_date'=>'2026-12-13','priority'=>'normal','assigned_user_id'=>$m->user_id]);
        $this->profileArchivedResult($otherTask,$m,$owner,'2026-12-13 06:00:00');
        $token=$this->token($m);$path=$this->path($m,'/assets/'.$asset->id.'/inspection-profile');
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonPath('data.history_available',true)
            ->assertJsonPath('data.from','2025-12-14')->assertJsonPath('data.through','2026-12-14')
            ->assertJsonCount(25,'data.history')->assertJsonPath('data.history.0.date','2026-11-25')
            ->assertJsonPath('data.history.0.result','attention')->assertJsonPath('data.history.0.fail',1)
            ->assertJsonPath('data.has_more',true)->assertDontSee('PRIVATE SUMMARY')->assertDontSee('PRIVATE HISTORY');
        $this->requestApi('GET',$path.'?page=2',$token)->assertOk()->assertJsonCount(1,'data.history')
            ->assertJsonPath('data.history.0.date','2025-12-14')->assertJsonPath('data.has_more',false);
    }
    public function test_assigned_tasks_only_and_owner_cannot_start_mobile_inspection(): void
    {
        [$m,$owner,$task,$qr]=$this->taskFixture();$token=$this->token($m);
        $this->requestApi('GET',$this->path($m,'/tasks'),$token)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$task->id);
        $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'inspector']);
        $this->requestApi('GET',$this->path($other,'/tasks/'.$task->id),$this->token($other))->assertNotFound();
        $this->requestApi('POST',$this->path($owner,'/tasks/'.$task->id.'/start'),$this->token($owner),$this->startPayload($qr))->assertForbidden();
    }
    public function test_asset_types_are_active_paginated_and_tenant_scoped(): void
    {
        [$m,$owner,,,,,$asset]=$this->taskFixture();
        $this->asMember($owner);$type=$asset->type;
        $second=AssetType::create(['asset_category_id'=>$type->asset_category_id,'code'=>'CO2','name'=>'CO2']);
        $inactive=AssetType::create(['asset_category_id'=>$type->asset_category_id,'code'=>'OLD','name'=>'Old','is_active'=>false]);
        [,,$otherOwner]=$this->fixture();$this->asMember($otherOwner);
        $cat=AssetCategory::create(['code'=>'OTHER','name'=>'Other tenant']);
        $foreign=AssetType::create(['asset_category_id'=>$cat->id,'code'=>'OTHER','name'=>'Other type']);
        $token=$this->token($m);$path=$this->path($m,'/asset-types');
        $this->requestApi('GET',$path.'?per_page=1',$token)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$second->id)->assertJsonPath('meta.has_more',true);
        $this->requestApi('GET',$path.'?per_page=1&page=2',$token)->assertOk()->assertJsonPath('data.0.id',$type->id)->assertJsonPath('data.0.category','Fire')->assertJsonPath('meta.has_more',false);
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonCount(2,'data')->assertJsonMissing(['id'=>$inactive->id])->assertJsonMissing(['id'=>$foreign->id]);
        $this->requestApi('GET',$this->path($otherOwner,'/asset-types'),$token)->assertNotFound();
    }
    public function test_asset_types_requires_assets_entitlement_and_bearer(): void
    {
        [, $m]=$this->fixture('viewer',true,true,['assets.core','inspections.templates','inspections.scheduling','inspections.execute','inspections.qr','inspections.geofence','findings.risk','findings.corrective','work_orders.core','work_orders.sla']);
        $this->getJson('/api/v1'.$this->path($m,'/asset-types'))->assertUnauthorized();
        $this->requestApi('GET',$this->path($m,'/asset-types'),$this->token($m))->assertForbidden();
    }
    public function test_apar_filter_is_applied_before_pagination_and_combines_asset_status(): void
    {
        [$m,$owner,$task,,,,$asset]=$this->taskFixture();$this->asMember($owner);
        $type=$asset->type;
        $otherType=AssetType::create(['asset_category_id'=>$type->asset_category_id,'code'=>'HYD','name'=>'Hydrant']);
        $otherAsset=Asset::create(['asset_type_id'=>$otherType->id,'area_id'=>$asset->area_id,'code'=>'H','name'=>'Hydrant']);
        $assignment=InspectionAssignment::create(['asset_type_id'=>$otherType->id,'version_id'=>$task->version_id]);
        $otherTask=app(\App\Services\ManualInspectionTasks::class)->create(['asset_id'=>$otherAsset->id,'assignment_id'=>$assignment->id,'due_date'=>'2026-12-01','priority'=>'normal','assigned_user_id'=>$m->user_id]);
        $token=$this->token($m);$path=$this->path($m,'/tasks');
        $this->requestApi('GET',$path.'?per_page=1',$token)->assertOk()->assertJsonPath('data.0.id',$otherTask->id)->assertJsonPath('meta.has_more',true);
        $this->requestApi('GET',$path.'?per_page=1&asset_type_ids='.$type->id,$token)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$task->id)->assertJsonPath('meta.has_more',false);
        $this->requestApi('GET',$path.'?asset_type_ids='.$type->id.','.$otherType->id,$token)->assertOk()->assertJsonCount(2,'data');
        $this->requestApi('GET',$path.'?asset_type_ids='.$type->id.'&asset_id='.$otherAsset->id,$token)->assertOk()->assertJsonCount(0,'data');
        $this->requestApi('GET',$path.'?asset_type_ids='.$type->id.'&asset_id='.$asset->id.'&status=pending',$token)->assertOk()->assertJsonPath('data.0.id',$task->id);
        $this->requestApi('GET',$path.'?asset_type_ids='.$type->id.'&status=completed',$token)->assertOk()->assertJsonCount(0,'data');
    }
    public function test_filtered_tasks_never_expand_assignment_or_tenant_scope(): void
    {
        [$m,$owner,$task,,,,$asset]=$this->taskFixture();$other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'inspector']);
        $token=$this->token($other);$path=$this->path($other,'/tasks');
        $this->requestApi('GET',$path.'?asset_type_ids='.$asset->asset_type_id.'&asset_id='.$asset->id,$token)->assertOk()->assertJsonCount(0,'data');
        $this->requestApi('GET',$this->path($owner,'/tasks?asset_id='.$asset->id),$this->token($owner))->assertForbidden();
        $token=$this->token($m);$path=$this->path($m,'/tasks');
        $this->requestApi('GET',$path.'?asset_type_ids='.(string)Str::ulid(),$token)->assertOk()->assertJsonCount(0,'data');
    }
    public function test_apar_filters_reject_unbounded_or_malformed_ids(): void
    {
        [$m,,,,,,$asset]=$this->taskFixture();$token=$this->token($m);$path=$this->path($m,'/tasks');
        foreach(['asset_type_ids=bad','asset_type_ids[]=bad','asset_id=bad','asset_type_ids='.implode(',',array_fill(0,26,$asset->asset_type_id))] as $query)
            $this->requestApi('GET',$path.'?'.$query,$token)->assertUnprocessable();
    }

    public function test_start_idempotent_and_conflicting_payload_denied(): void
    {
        [$m,,$task,$qr]=$this->taskFixture();$token=$this->token($m);$p=$this->path($m,'/tasks/'.$task->id.'/start');$d=$this->startPayload($qr);
        $id=$this->requestApi('POST',$p,$token,$d)->assertOk()->json('data.execution_id');
        $this->requestApi('POST',$p,$token,$d)->assertOk()->assertJsonPath('replayed',true)->assertJsonPath('data.execution_id',$id);
        $d['qr']='different';$this->requestApi('POST',$p,$token,$d)->assertStatus(409)->assertJsonPath('error.code','operation_conflict');
        $this->assertDatabaseCount('inspection_executions',1);$this->assertDatabaseCount('inspection_location_events',1);
    }
    public function test_denied_location_and_qr_audit_persist(): void
    {
        [$m,,$task,$qr]=$this->taskFixture();$token=$this->token($m);$p=$this->path($m,'/tasks/'.$task->id.'/start');
        $this->requestApi('POST',$p,$token,$this->startPayload($qr,['sample'=>$this->sample(['latitude'=>-7.7])]))->assertUnprocessable();
        $this->requestApi('POST',$p,$token,$this->startPayload(''))->assertUnprocessable();
        $this->assertDatabaseHas('inspection_location_events',['validation_result'=>'denied']);$this->assertDatabaseHas('inspection_qr_events',['result'=>'denied']);$this->assertDatabaseCount('inspection_executions',0);
    }
    public function test_token_bound_checklist_grant_and_expiry(): void
    {
        [$m,,,,,,$token,$e,$path]=$this->started();
        $other=$this->token($m);$this->requestApi('GET',$path,$other)->assertForbidden();
        DB::table('mobile_api_checklist_grants')->where('execution_id',$e)->update(['expires_at'=>'2026-12-14 04:59:59']);
        $this->requestApi('GET',$path,$token)->assertForbidden();
    }
    public function test_optimistic_draft_and_replay(): void
    {
        [,,,, $q,,$token,,$path,$rev]=$this->started();
        $d=['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'pass']];
        $new=$this->requestApi('PUT',$path.'/draft',$token,$d)->assertOk()->json('data.revision');$this->assertNotSame($rev,$new);
        $this->requestApi('PUT',$path.'/draft',$token,$d)->assertOk()->assertJsonPath('replayed',true);
        $d['operation_id']=(string)Str::uuid();$d['answers'][$q->id]='fail';
        $this->requestApi('PUT',$path.'/draft',$token,$d)->assertStatus(409)->assertJsonPath('error.code','stale_revision');
        $this->assertDatabaseCount('inspection_answers',1);
    }
    public function test_submit_exactly_once_and_grant_consumed(): void
    {
        [,,, $qr,$q,,$token,$e,$path,$rev]=$this->started();
        $rev=$this->requestApi('PUT',$path.'/draft',$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'pass']])->assertOk()->json('data.revision');
        $d=$this->startPayload($qr,['revision'=>$rev]);
        $id=$this->requestApi('POST',$path.'/submit',$token,$d)->assertOk()->json('data.submission_id');
        $this->requestApi('POST',$path.'/submit',$token,$d)->assertOk()->assertJsonPath('replayed',true)->assertJsonPath('data.submission_id',$id);
        $this->assertDatabaseCount('inspection_submissions',1);$this->assertDatabaseCount('mobile_api_checklist_grants',0);
        $this->assertDatabaseHas('inspection_executions',['id'=>$e,'status'=>'submitted']);
    }
    public function test_evidence_quota_enforced_independent_of_web_flag(): void
    {
        [,,,,,$photo,$token,,$path,$rev]=$this->started(true,0);
        $im=imagecreatetruecolor(10,10);ob_start();imagepng($im);$bytes=ob_get_clean();
        $this->requestApi('PUT',$path.'/evidence/'.$photo->id,$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'image'=>'data:image/png;base64,'.base64_encode($bytes)])
            ->assertStatus(409)->assertJsonPath('error.code','quota_exceeded');
        $this->assertDatabaseCount('inspection_answers',0);
    }
    public function test_evidence_metadata_returned_without_payload(): void
    {
        [,,,,,$photo,$token,,$path,$rev]=$this->started(true);
        $im=imagecreatetruecolor(10,10);ob_start();imagepng($im);$bytes=ob_get_clean();
        $this->requestApi('PUT',$path.'/evidence/'.$photo->id,$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'image'=>'data:image/png;base64,'.base64_encode($bytes)])
            ->assertOk()->assertJsonPath('data.evidence.kind','photo')->assertJsonMissingPath('data.evidence.data');
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonMissingPath('data.answers.'.$photo->id.'.data');
    }
    public function test_read_only_lifecycle_allows_reads_not_mobile_writes(): void
    {
        [$m,,$task,$qr]=$this->taskFixture();$token=$this->token($m);
        DB::table('tenant_subscriptions')->where('tenant_id',$m->tenant_id)->update(['starts_at'=>'2026-12-01 00:00:00','ends_at'=>'2026-12-12 00:00:00','grace_ends_at'=>'2026-12-12 00:00:00']);
        $this->requestApi('GET',$this->path($m,'/tasks'),$token)->assertOk();
        $this->requestApi('POST',$this->path($m,'/tasks/'.$task->id.'/start'),$token,$this->startPayload($qr))->assertForbidden();
    }
    public function test_audit_and_cli_revoke(): void
    {
        [, $m]=$this->fixture();$r=$this->login($m)->assertOk();$this->assertSame(0,Artisan::call('inspectra:audit-api'));
        $this->assertSame(1,Artisan::call('inspectra:api:revoke',['token-id'=>$r->json('data.token_id')]));
        $this->assertSame(0,Artisan::call('inspectra:api:revoke',['token-id'=>$r->json('data.token_id'),'--confirm'=>true]));
        $this->requestApi('GET','/me',$r->json('data.access_token'))->assertUnauthorized();
    }
    public function test_legacy_findings_and_work_order_routes_are_retired(): void
    {
        [, $m]=$this->fixture();$token=$this->token($m);
        $this->requestApi('GET',$this->path($m,'/findings'),$token)->assertNotFound();
        $this->requestApi('GET',$this->path($m,'/work-orders'),$token)->assertNotFound();
        $this->requestApi('GET',$this->path($m,'/follow-ups'),$token)->assertOk()->assertJsonCount(0,'data');
    }
    public function test_logout_all_revokes_both_devices(): void
    {
        [, $m]=$this->fixture();$a=$this->token($m);$b=$this->token($m);
        $this->requestApi('POST','/auth/logout-all',$a)->assertOk();
        $this->requestApi('GET','/me',$a)->assertUnauthorized();
        $this->requestApi('GET','/me',$b)->assertUnauthorized();
    }

    public function test_operation_insert_failure_rolls_back_start_and_grant(): void
    {
        [$m,,$task,$qr]=$this->taskFixture();$token=$this->token($m);
        DB::unprepared("CREATE TRIGGER fail_api_operation BEFORE INSERT ON mobile_api_operations BEGIN SELECT RAISE(ABORT, 'forced operation failure'); END");
        try {
            $this->requestApi('POST',$this->path($m,'/tasks/'.$task->id.'/start'),$token,$this->startPayload($qr))->assertStatus(500)->assertJsonPath('error.code','server_error');
            $this->assertDatabaseCount('inspection_executions',0);
            $this->assertDatabaseCount('inspection_location_events',0);
            $this->assertDatabaseCount('mobile_api_checklist_grants',0);
            $this->assertDatabaseHas('inspection_tasks',['id'=>$task->id,'status'=>'pending']);
        } finally {DB::unprepared('DROP TRIGGER fail_api_operation');}
    }

    public function test_api_resolves_and_starts_with_new_public_url_even_when_public_page_is_private(): void
    {
        config(['app.url'=>'https://inspectra.example.test']);
        [$m,$owner,$task,$legacy,$question,$photo,$asset]=$this->taskFixture();
        $row=DB::table('asset_qr_identities')->where('tenant_id',$m->tenant_id)->where('asset_id',$asset->id)->first();
        $url=\App\Services\AssetQrPayload::url((string)$row->id,$row->token);
        $this->assertFalse((bool)$row->public_enabled);
        $token=$this->token($m);
        $this->requestApi('POST',$this->path($m,'/qr/resolve'),$token,['qr'=>$url])->assertOk()->assertJsonPath('data.id',$task->asset_id);
        $this->requestApi('POST',$this->path($m,'/tasks/'.$task->id.'/start'),$token,$this->startPayload($url))->assertOk();
    }

    private function patrolSettings(TenantMembership $owner, array $checkpoints, bool $photo=false): void
    {
        $this->asMember($owner);
        $svc=app(\App\Services\Field\FieldSettings::class);
        $d=$svc::defaults();unset($d['revision']);
        $d=array_replace($d,['patrol_enabled'=>true,'checkpoints'=>$checkpoints,'min_minutes'=>1,'max_minutes'=>3,'min_gap_seconds'=>10,'patrol_photo'=>$photo,'photo_days'=>1,'announcement_enabled'=>true,'announcement'=>'Safety briefing']);
        $svc->save($d,0);
    }
    private function photoFixture(): string {
        $im=imagecreatetruecolor(450,320);imagefill($im,0,0,imagecolorallocate($im,30,120,180));
        ob_start();imagejpeg($im,null,80);$bytes=ob_get_clean();return 'data:image/jpeg;base64,'.base64_encode($bytes);
    }
    public function test_field_owner_settings_and_patrol_server_time_and_gps_workflow(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture();
        $this->patrolSettings($owner,[$asset->id]);
        $token=$this->token($m);$path=$this->path($m,'/field/patrols');
        $this->requestApi('GET',$this->path($m,'/field/settings'),$token)->assertOk()->assertJsonPath('data.announcement','Safety briefing')->assertJsonPath('data.patrol_enabled',true);
        $start=['operation_id'=>(string)Str::uuid()];
        $run=$this->requestApi('POST',$path,$token,$start)->assertOk()->json('data.id');
        $this->requestApi('POST',$path,$token,$start)->assertOk()->assertJsonPath('replayed',true)->assertJsonPath('data.id',$run);
        $this->requestApi('POST',$path.'/'.$run.'/finish',$token,['operation_id'=>(string)Str::uuid()])->assertStatus(409)->assertJsonPath('error.code','patrol_incomplete');
        $challenge=$this->requestApi('POST',$path.'/'.$run.'/challenge',$token)->assertOk()->json('data.challenge');
        $qr='inspectra:v1:'.DB::table('asset_qr_identities')->where('asset_id',$asset->id)->value('token');
        $d=['operation_id'=>(string)Str::uuid(),'position'=>0,'challenge'=>$challenge,'qr'=>$qr,'sample'=>$this->sample(['is_mock_location'=>true])];
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertStatus(422)->assertJsonPath('error.code','patrol_location_invalid');
        $d['sample']=$this->sample(['is_mock_location'=>false,'latitude'=>-8.1]);
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertStatus(422)->assertJsonPath('error.code','patrol_outside_geofence');
        $d['sample']=$this->sample(['is_mock_location'=>false,'captured_at'=>'2026-12-14T04:50:00Z']);
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertStatus(422)->assertJsonPath('error.code','patrol_location_invalid');
        $d['sample']=$this->sample(['is_mock_location'=>false]);
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertOk()->assertJsonPath('data.position',1);
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertOk()->assertJsonPath('replayed',true);
        $d['operation_id']=(string)Str::uuid();$this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertStatus(409);
        $this->assertDatabaseCount('safety_patrol_checks',1);
        $this->requestApi('POST',$path.'/'.$run.'/finish',$token,['operation_id'=>(string)Str::uuid()])->assertStatus(409)->assertJsonPath('error.code','patrol_too_fast');
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:05','UTC'));
        $this->requestApi('POST',$path.'/'.$run.'/finish',$token,['operation_id'=>(string)Str::uuid()])->assertOk()->assertJsonPath('data.status','completed');
        $this->assertSame(0,Artisan::call('inspectra:audit-field'));
        $this->assertSame(0,Artisan::call('inspectra:audit-api'));
    }
    public function test_field_patrol_scope_role_and_deadline(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture();$this->patrolSettings($owner,[$asset->id]);
        $a=$this->token($m);$path=$this->path($m,'/field/patrols');
        $run=$this->requestApi('POST',$path,$a,['operation_id'=>(string)Str::uuid()])->assertOk()->json('data.id');
        $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'inspector']);$b=$this->token($other);
        $this->requestApi('GET',$path,$b)->assertOk()->assertJsonCount(0,'data.patrols');
        $this->requestApi('POST',$path.'/'.$run.'/challenge',$b)->assertNotFound();
        $this->requestApi('POST',$path,$this->token($owner),['operation_id'=>(string)Str::uuid()])->assertForbidden();
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:04:00','UTC'));
        $this->requestApi('GET',$path,$a)->assertOk()->assertJsonPath('data.patrols.0.status','expired');
        $this->requestApi('POST',$path.'/'.$run.'/challenge',$a)->assertStatus(409);
        $new=$this->requestApi('POST',$path,$a,['operation_id'=>(string)Str::uuid()])->assertOk()->json('data.id');
        $this->assertNotSame($run,$new);$this->assertDatabaseHas('safety_patrols',['id'=>$run,'status'=>'expired']);
    }
    public function test_patrol_photo_quota_stamp_duplicate_and_retention(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture();$this->patrolSettings($owner,[$asset->id],true);
        $token=$this->token($m);$path=$this->path($m,'/field/patrols');
        $run=$this->requestApi('POST',$path,$token,['operation_id'=>(string)Str::uuid()])->assertOk()->json('data.id');
        $qr='inspectra:v1:'.DB::table('asset_qr_identities')->where('asset_id',$asset->id)->value('token');
        $nonce=$this->requestApi('POST',$path.'/'.$run.'/challenge',$token)->assertOk()->json('data.challenge');
        $d=['operation_id'=>(string)Str::uuid(),'position'=>0,'challenge'=>$nonce,'qr'=>$qr,'sample'=>$this->sample(['is_mock_location'=>false])];
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertStatus(422)->assertJsonPath('error.code','patrol_photo_required');
        $d['image']=$this->photoFixture();
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertOk()->assertJsonMissingPath('data.photo_data');
        $c=DB::table('safety_patrol_checks')->first();$bytes=base64_decode($c->photo_data,true);
        $this->assertLessThanOrEqual(100000,strlen($bytes));$this->assertSame($c->photo_hash,hash('sha256',$bytes));
        $this->assertSame((int)$c->photo_bytes,app(\App\Services\Saas\StorageQuota::class)->used($m->tenant_id));
        $this->requestApi('POST',$path.'/'.$run.'/cancel',$token,[])->assertOk();
        $second=$this->requestApi('POST',$path,$token,['operation_id'=>(string)Str::uuid()])->assertOk()->json('data.id');
        $d['challenge']=$this->requestApi('POST',$path.'/'.$second.'/challenge',$token)->assertOk()->json('data.challenge');$d['operation_id']=(string)Str::uuid();
        $this->requestApi('POST',$path.'/'.$second.'/check',$token,$d)->assertStatus(422)->assertJsonPath('error.code','patrol_photo_reused');
        $this->travelTo(CarbonImmutable::parse('2026-12-15 05:01:00','UTC'));
        $this->assertSame(0,Artisan::call('inspectra:photos:purge',['--dry-run'=>true]));
        $this->assertNotNull(DB::table('safety_patrol_checks')->where('id',$c->id)->value('photo_data'));
        $this->assertSame(0,Artisan::call('inspectra:photos:purge'));
        $this->assertDatabaseHas('safety_patrol_checks',['id'=>$c->id,'photo_data'=>null,'photo_bytes'=>0,'photo_hash'=>$c->photo_hash]);
        $this->assertSame(0,app(\App\Services\Saas\StorageQuota::class)->used($m->tenant_id));
        $this->assertSame(0,Artisan::call('inspectra:audit-field'));
    }
    public function test_field_photo_zero_plan_capacity_and_owner_only_setting(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture(false,0);
        $this->asMember($owner);
        $svc=app(\App\Services\Field\FieldSettings::class);$d=$svc::defaults();unset($d['revision']);
        $d=array_replace($d,['patrol_enabled'=>true,'checkpoints'=>[$asset->id],'patrol_photo'=>true]);
        try{$svc->save($d,0);$this->fail('Zero storage plan allowed mandatory patrol photo');}catch(\Illuminate\Validation\ValidationException){}
        $this->asMember($m);$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$svc->save($d,0);
    }
    public function test_mobile_photo_retention_preserves_pending_and_approved_manifest(): void {
        [$m,$owner,$task,$qr,$q,$photo,$token,$e,$path,$rev]=$this->started(true);
        // Set retention prospectively before new photo upload.
        $this->asMember($owner);$svc=app(\App\Services\Field\FieldSettings::class);$d=$svc::defaults();unset($d['revision']);$d['photo_days']=1;$svc->save($d,0);
        $rev=$this->requestApi('PUT',$path.'/evidence/'.$photo->id,$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'image'=>$this->photoFixture()])->assertOk()->json('data.revision');
        $rev=$this->requestApi('PUT',$path.'/draft',$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'pass']])->assertOk()->json('data.revision');
        $this->requestApi('POST',$path.'/submit',$token,$this->startPayload($qr,['revision'=>$rev]))->assertOk();
        $sid=DB::table('inspection_submissions')->where('execution_id',$e)->first();
        $answer=DB::table('inspection_answers')->where('execution_id',$e)->where('question_id',$photo->id)->first();
        $this->travelTo(CarbonImmutable::parse('2026-12-15 05:01:00','UTC'));
        $this->assertSame(0,Artisan::call('inspectra:photos:purge'));
        $this->assertSame($answer->value,DB::table('inspection_answers')->where('id',$answer->id)->value('value'));
        $this->asMember($owner);app(\App\Services\InspectionSubmission::class)->review($task->id,$sid->id,'approve',null);
        $this->assertSame(0,Artisan::call('inspectra:photos:purge'));
        $v=json_decode(DB::table('inspection_answers')->where('id',$answer->id)->value('value'),true);
        $this->assertArrayNotHasKey('data',$v);$this->assertArrayHasKey('photo_deleted_at',$v);
        $this->assertSame($sid->answer_manifest,DB::table('inspection_submissions')->where('id',$sid->id)->value('answer_manifest'));
        $this->assertSame(0,app(\App\Services\Saas\StorageQuota::class)->used($m->tenant_id));
    }
    public function test_push_device_opt_in_encrypted_and_revoked_before_delivery(): void {
        [$m,,$task]=$this->taskFixture();$token=$this->token($m);$path=$this->path($m,'/field/push');
        $registration=str_repeat('R',80).':token';
        $this->requestApi('PUT',$path,$token,['registration'=>$registration])->assertStatus(503);
        config(['inspectra-field.push_enabled'=>true]);
        $this->requestApi('PUT',$path,$token,['registration'=>$registration])->assertOk();
        $d=DB::table('mobile_push_devices')->first();
        $this->assertNotSame($registration,$d->registration_cipher);$this->assertSame(hash('sha256',$registration),$d->registration_hash);
        $this->assertGreaterThan(0,app(\App\Services\Notifications\ReminderInbox::class)->generateTenant($m->tenant_id));
        $svc=app(\App\Services\Field\PushDelivery::class);$this->assertGreaterThan(0,$svc->enqueue(25));$this->assertSame(0,$svc->enqueue(25));
        $delivery=DB::table('mobile_push_deliveries')->first();
        $this->requestApi('POST','/auth/logout',$token,[])->assertOk();
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $this->assertSame('cancelled',$svc->deliver($delivery->id));
        $this->assertDatabaseHas('mobile_push_deliveries',['id'=>$delivery->id,'state'=>'cancelled']);
    }

    public function test_patrol_order_interval_and_challenge_bound_to_token(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture();$this->asMember($owner);
        $other=Asset::create(['asset_type_id'=>$asset->asset_type_id,'area_id'=>$asset->area_id,'code'=>'CHECK2','name'=>'Second checkpoint']);
        $otherQr='inspectra:v1:'.app(AssetQrService::class)->issue($other)->token;
        LocationGeofence::create(['asset_id'=>$other->id,'latitude'=>-7.8,'longitude'=>112,'radius_meters'=>50,'max_accuracy_meters'=>30]);
        $this->patrolSettings($owner,[$asset->id,$other->id]);$token=$this->token($m);$token2=$this->token($m);
        $path=$this->path($m,'/field/patrols');$run=$this->requestApi('POST',$path,$token,['operation_id'=>(string)Str::uuid()])->assertOk()->json('data.id');
        $nonce=$this->requestApi('POST',$path.'/'.$run.'/challenge',$token)->assertOk()->json('data.challenge');
        $d=['operation_id'=>(string)Str::uuid(),'position'=>0,'challenge'=>$nonce,'qr'=>$otherQr,'sample'=>$this->sample(['is_mock_location'=>false])];
        $this->requestApi('POST',$path.'/'.$run.'/check',$token2,$d)->assertStatus(409)->assertJsonPath('error.code','patrol_challenge_expired');
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertStatus(422)->assertJsonPath('error.code','patrol_wrong_checkpoint');
        $d['qr']='inspectra:v1:'.DB::table('asset_qr_identities')->where('asset_id',$asset->id)->value('token');
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertOk();
        $this->requestApi('POST',$path.'/'.$run.'/challenge',$token)->assertStatus(409)->assertJsonPath('error.code','patrol_too_fast');
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:00:11','UTC'));
        $d['challenge']=$this->requestApi('POST',$path.'/'.$run.'/challenge',$token)->assertOk()->json('data.challenge');
        $d['operation_id']=(string)Str::uuid();$d['position']=1;$d['qr']=$otherQr;$d['sample']=$this->sample(['is_mock_location'=>false]);
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,$d)->assertOk()->assertJsonPath('data.position',2);
    }
    public function test_fcm_http_v1_fake_transport_sends_generic_payload_only(): void {
        [$m]=$this->taskFixture();$token=$this->token($m);
        $path=tempnam(sys_get_temp_dir(),'inspectra-fcm-');
        $keyOptions=['config'=>base_path('tests/Fixtures/openssl-test.cnf'),'private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA];
        $key=openssl_pkey_new($keyOptions);
        $this->assertNotFalse($key);$this->assertTrue(openssl_pkey_export($key,$pem,null,$keyOptions));
        file_put_contents($path,json_encode(['type'=>'service_account','project_id'=>'inspectra-test','client_email'=>'test@inspectra-test.iam.gserviceaccount.com','private_key'=>$pem]));
        try{
            config(['inspectra-field.push_enabled'=>true,'inspectra-field.firebase_project'=>'inspectra-test','inspectra-field.firebase_service_account'=>$path]);
            $this->requestApi('PUT',$this->path($m,'/field/push'),$token,['registration'=>str_repeat('R',80).':token'])->assertOk();
            app(\App\Services\Notifications\ReminderInbox::class)->generateTenant($m->tenant_id);
            $svc=app(\App\Services\Field\PushDelivery::class);$svc->enqueue(25);
            $delivery=DB::table('mobile_push_deliveries')->first();
            \Illuminate\Support\Facades\Http::preventStrayRequests();
            \Illuminate\Support\Facades\Http::fake([
                'https://oauth2.googleapis.com/token'=>\Illuminate\Support\Facades\Http::response(['access_token'=>'fake-access','expires_in'=>3600],200),
                'https://fcm.googleapis.com/v1/projects/inspectra-test/messages:send'=>\Illuminate\Support\Facades\Http::response(['name'=>'projects/inspectra-test/messages/123'],200),
            ]);
            $this->assertSame('sent',$svc->deliver($delivery->id));
            \Illuminate\Support\Facades\Http::assertSent(function($request)use($m){
                if(!str_contains($request->url(),'messages:send'))return false;
                $message=$request->data()['message'];
                return $message['notification']['title']==='INSPECTRA'&&!isset($message['data'])&&!str_contains(json_encode($message),$m->tenant_id)&&!str_contains(json_encode($message),$m->user->email);
            });
            $this->assertSame('skipped',$svc->deliver($delivery->id));
            $this->requestApi('POST',$this->path($m,'/field/push/test'),$token)->assertOk()->assertJsonPath('data.accepted_by_fcm',true);
            $this->requestApi('POST',$this->path($m,'/field/push/test'),$token)->assertStatus(429);
            \Illuminate\Support\Facades\Http::assertSent(fn($request)=>str_contains($request->url(),'messages:send')&&($request->data()['message']['notification']['body']??null)==='Uji koneksi push / Push connectivity test');

        }finally{@unlink($path);}
    }

    public function test_operations_monitor_refresh_tracks_patrol_and_effective_expiry(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture();$this->patrolSettings($owner,[$asset->id]);
        $svc=app(\App\Services\OperationsMonitor::class);$this->asMember($owner);
        $this->assertSame(0,$svc->snapshot(1)['pStats']['active']);
        $token=$this->token($m);$path=$this->path($m,'/field/patrols');
        $run=$this->requestApi('POST',$path,$token,['operation_id'=>(string)Str::uuid()])->assertOk()->json('data.id');
        $challenge=$this->requestApi('POST',$path.'/'.$run.'/challenge',$token)->assertOk()->json('data.challenge');
        $qr='inspectra:v1:'.DB::table('asset_qr_identities')->where('asset_id',$asset->id)->value('token');
        $this->requestApi('POST',$path.'/'.$run.'/check',$token,['operation_id'=>(string)Str::uuid(),'position'=>0,'challenge'=>$challenge,'qr'=>$qr,'sample'=>$this->sample(['is_mock_location'=>false])])->assertOk();
        $this->asMember($owner);$snap=$svc->snapshot(1,$run);
        $this->assertTrue($snap['patrolAllowed']);
        $this->assertSame(1,$snap['pStats']['active']);
        $this->assertSame(1,$snap['pStats']['checkpoints']);
        $this->assertCount(1,$snap['checks']);
        $this->assertSame(1,$snap['patrols']->first()->expected);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:04:00','UTC'));
        $this->assertSame(1,$svc->snapshot(1)['pStats']['expired']);
        $this->assertDatabaseHas('safety_patrols',['id'=>$run,'status'=>'active']);
        $this->asMember($m);$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$svc->snapshot(1);
    }
    private function offlinePayload(string $qr,array $answers=[],?string $photo=null): array {
        return ['started_at'=>now('UTC')->subMinute()->format('Y-m-d\TH:i:s\Z'),'finished_at'=>now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'checks'=>[['qr'=>$qr,'captured_at'=>now('UTC')->format('Y-m-d\TH:i:s\Z'),'sample'=>null]+($photo?['image'=>$photo]:[])],
            'answers'=>$answers];
    }
    public function test_offline_inspection_prepare_sync_review_and_replay_are_separate_from_online_records(): void {
        [$m,$owner,$task,$qr,$q]=$this->taskFixture();
        $token=$this->token($m);$path=$this->path($m,'/field/offline');
        $d=['request_id'=>(string)Str::uuid(),'kind'=>'inspection','task_id'=>$task->id];
        $permit=$this->requestApi('POST',$path,$token,$d)->assertOk()->assertJsonPath('data.snapshot.questions.0.id',$q->id)->json('data.id');
        $this->requestApi('POST',$path,$token,$d)->assertOk()->assertJsonPath('data.id',$permit);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));
        $payload=$this->offlinePayload($qr,[$q->id=>'fail']);
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$payload)->assertOk()->assertJsonPath('data.status','pending_review');
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$payload)->assertOk()->assertJsonPath('data.status','pending_review');
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,array_replace($payload,['answers'=>[$q->id=>'pass']]))->assertStatus(409);
        $this->assertDatabaseHas('inspection_tasks',['id'=>$task->id,'status'=>'pending']);
        $this->assertDatabaseCount('inspection_executions',0);
        $report=json_decode(DB::table('offline_field_reports')->where('id',$permit)->value('report'),true);
        $this->assertSame('unavailable',$report['checks'][0]['gps_status']);
        $this->assertTrue($report['answers'][$q->id]['finding']);
        $this->assertStringNotContainsString($qr,json_encode($report));
        $this->asMember($owner);app(\App\Services\Field\OfflineReports::class)->review($permit,'accepted','Evidence reviewed, GPS unavailable');
        $this->requestApi('GET',$path.'/'.$permit,$token)->assertOk()->assertJsonPath('data.status','accepted');
        $this->assertDatabaseCount('inspection_executions',0);
    }
    public function test_offline_patrol_missing_gps_photo_and_retention(): void {
        [$m,$owner,,$qr,,,$asset]=$this->taskFixture();$this->patrolSettings($owner,[$asset->id],true);
        $token=$this->token($m);$path=$this->path($m,'/field/offline');
        $permit=$this->requestApi('POST',$path,$token,['request_id'=>(string)Str::uuid(),'kind'=>'patrol'])->assertOk()->json('data.id');
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));
        $payload=$this->offlinePayload($qr);
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$payload)->assertStatus(422)->assertJsonPath('error.code','patrol_photo_required');
        $payload=$this->offlinePayload($qr,[],$this->photoFixture());
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$payload)->assertOk()->assertJsonPath('data.status','pending_review');
        $row=DB::table('offline_field_reports')->where('id',$permit)->first();
        $this->assertGreaterThan(0,$row->photo_bytes);$this->assertLessThanOrEqual(100000,$row->photo_bytes);
        $this->assertSame((int)$row->photo_bytes,app(\App\Services\Saas\StorageQuota::class)->used($m->tenant_id));
        $this->assertDatabaseCount('safety_patrols',0);
        $this->travelTo(CarbonImmutable::parse('2026-12-16 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 05:01:00','UTC'));
        $this->artisan('inspectra:photos:purge')->assertExitCode(0);
        $row=DB::table('offline_field_reports')->where('id',$permit)->first();
        $this->assertSame(0,(int)$row->photo_bytes);
        $this->assertArrayNotHasKey('data',json_decode($row->report,true)['checks'][0]['photo']);
        $this->assertDatabaseCount('offline_field_photo_hashes',1);
    }
    public function test_offline_scope_wrong_qr_and_no_unassigned_access(): void {
        [$m,$owner,$task,$qr,$q]=$this->taskFixture();
        $token=$this->token($m);$path=$this->path($m,'/field/offline');
        $another=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'inspector']);$other=$this->token($another);
        $d=['request_id'=>(string)Str::uuid(),'kind'=>'inspection','task_id'=>$task->id];
        $this->requestApi('POST',$path,$other,$d)->assertNotFound();
        $permit=$this->requestApi('POST',$path,$token,$d)->assertOk()->json('data.id');
        $this->requestApi('GET',$path.'/'.$permit,$other)->assertNotFound();
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));
        $payload=$this->offlinePayload('inspectra:v1:'.str_repeat('a',64),[$q->id=>'pass']);
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$payload)->assertNotFound();
        $this->assertDatabaseHas('offline_field_reports',['id'=>$permit,'status'=>'prepared']);
        $this->requestApi('DELETE',$path.'/'.$permit,$token)->assertOk()->assertJsonPath('data.status','cancelled');
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$this->offlinePayload($qr,[$q->id=>'pass']))->assertStatus(409);
    }
    public function test_offline_patrol_changed_route_rejects_sync(): void {
        [$m,$owner,,$qr,,,$asset]=$this->taskFixture();$this->patrolSettings($owner,[$asset->id]);
        $token=$this->token($m);$path=$this->path($m,'/field/offline');
        $permit=$this->requestApi('POST',$path,$token,['request_id'=>(string)Str::uuid(),'kind'=>'patrol'])->assertOk()->json('data.id');
        $this->asMember($owner);$s=app(\App\Services\Field\FieldSettings::class);$d=$s->read($owner->tenant_id);unset($d['revision']);$d['min_gap_seconds']=20;$s->save($d,1);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$this->offlinePayload($qr))->assertStatus(409)->assertJsonPath('error.code','offline_route_changed');
    }
    public function test_push_diagnostics_show_incomplete_configuration_and_marquee_settings(): void {
        [$m,$owner,,,,,$asset]=$this->taskFixture();$this->patrolSettings($owner,[$asset->id]);
        config(['inspectra-field.push_enabled'=>true,'inspectra-field.firebase_project'=>'inspectra-test','inspectra-field.firebase_service_account'=>'']);
        $token=$this->token($m);
        $this->requestApi('GET',$this->path($m,'/field/settings'),$token)->assertOk()
            ->assertJsonPath('data.push_enabled',true)->assertJsonPath('data.push_configured',false)
            ->assertJsonPath('data.announcement_enabled',true)->assertJsonPath('data.announcement','Safety briefing');
        $this->artisan('inspectra:push:diagnose')->expectsOutput('Firebase: credentials_unavailable')->assertExitCode(1);
    }


    private function approvedAnomaly(): array
    {
        [$m,$owner,$task,$qr,$q,,$token,$e,$path,$rev]=$this->started();
        $rev=$this->requestApi('PUT',$path.'/draft',$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'fail']])->assertOk()->json('data.revision');
        $sid=$this->requestApi('POST',$path.'/submit',$token,$this->startPayload($qr,['revision'=>$rev]))->assertOk()->json('data.submission_id');
        $this->assertDatabaseCount('corrective_findings',0);
        $this->asMember($owner);
        app(\App\Services\InspectionSubmission::class)->review($task->id,$sid,'approve',null);
        $finding=DB::table('corrective_findings')->where('tenant_id',$m->tenant_id)->where('submission_id',$sid)->value('id');
        $this->assertNotNull($finding);
        return [$m,$owner,$task,$qr,$q,$token,$sid,$finding];
    }

    public function test_followup_manual_repair_preserves_original_and_is_idempotent(): void
    {
        [$m,$owner,,,,$token,$sid,$finding]=$this->approvedAnomaly();
        $ownerToken=$this->token($owner);$path=$this->path($owner,'/follow-ups/'.$finding);
        $original=DB::table('inspection_submissions')->where('id',$sid)->value('answer_manifest');
        $this->requestApi('GET',$path,$token)->assertOk()->assertJsonPath('data.can_repair',false);
        $payload=['operation_id'=>(string)Str::uuid(),'note'=>'Replaced damaged component'];
        $this->requestApi('POST',$path.'/repair',$token,$payload)->assertForbidden();
        $this->requestApi('GET',$path,$ownerToken)->assertOk()->assertJsonPath('data.can_repair',true);
        $this->requestApi('POST',$path.'/repair',$ownerToken,$payload)->assertOk()->assertJsonPath('data.status','closed')->assertJsonPath('data.resolution_method','manual');
        $this->requestApi('POST',$path.'/repair',$ownerToken,$payload)->assertOk()->assertJsonPath('replayed',true);
        $payload['operation_id']=(string)Str::uuid();
        $this->requestApi('POST',$path.'/repair',$ownerToken,$payload)->assertStatus(409);
        $this->assertSame($original,DB::table('inspection_submissions')->where('id',$sid)->value('answer_manifest'));
        $this->assertDatabaseCount('inspection_finding_resolutions',1);
        $this->assertDatabaseHas('inspection_finding_resolutions',['finding_id'=>$finding,'actor_id'=>$owner->user_id,'method'=>'manual']);
        $this->assertSame(0,Artisan::call('inspectra:audit-api'));
    }

    public function test_followup_reinspection_closes_only_after_approved_matching_pass(): void
    {
        [$m,$owner,$task,$qr,$q,$token,$sid,$finding]=$this->approvedAnomaly();
        $ownerToken=$this->token($owner);$path=$this->path($owner,'/follow-ups/'.$finding);
        $payload=['operation_id'=>(string)Str::uuid(),'inspector_id'=>$m->user_id,'note'=>'Recheck repaired item'];
        $recheck=$this->requestApi('POST',$path.'/reinspect',$ownerToken,$payload)->assertOk()->assertJsonPath('data.status','open')->json('data.recheck_task_id');
        $this->assertNotSame($task->id,$recheck);
        $this->requestApi('POST',$path.'/reinspect',$ownerToken,$payload)->assertOk()->assertJsonPath('replayed',true);
        $payload['operation_id']=(string)Str::uuid();
        $this->requestApi('POST',$path.'/reinspect',$ownerToken,$payload)->assertStatus(409);
        $this->requestApi('GET',$this->path($m,'/tasks/'.$recheck),$token)->assertOk()->assertJsonPath('data.status','pending');
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));
        $e=$this->requestApi('POST',$this->path($m,'/tasks/'.$recheck.'/start'),$token,$this->startPayload($qr))->assertOk()->json('data.execution_id');
        $exec=$this->path($m,'/executions/'.$e);
        $rev=$this->requestApi('GET',$exec,$token)->assertOk()->json('data.revision');
        $rev=$this->requestApi('PUT',$exec.'/draft',$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'pass']])->assertOk()->json('data.revision');
        $new=$this->requestApi('POST',$exec.'/submit',$token,$this->startPayload($qr,['revision'=>$rev]))->assertOk()->json('data.submission_id');
        $this->assertDatabaseHas('corrective_findings',['id'=>$finding,'status'=>'open']);
        $this->asMember($owner);
        app(\App\Services\InspectionSubmission::class)->review($recheck,$new,'approve',null);
        $this->assertDatabaseHas('inspection_finding_resolutions',['finding_id'=>$finding,'method'=>'reinspection','recheck_submission_id'=>$new]);
        $this->assertDatabaseHas('corrective_findings',['id'=>$finding,'status'=>'closed']);
        $this->assertDatabaseCount('inspection_submissions',2);
        $this->assertSame(0,app(\App\Services\InspectionReports::class)->fitness()['stats']['attention']);
        $this->assertSame(1,app(\App\Services\InspectionReports::class)->fitness()['stats']['no_failed']);
    }

    public function test_followup_tenant_and_inspector_scope_and_inactive_assignment_denied(): void
    {
        [$m,$owner,,,,$token,,$finding]=$this->approvedAnomaly();
        $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'inspector']);
        $otherToken=$this->token($other);$ownerToken=$this->token($owner);
        $path=$this->path($owner,'/follow-ups/'.$finding);
        $this->requestApi('GET',$path,$otherToken)->assertNotFound();
        $this->requestApi('GET',$this->path($m,'/follow-ups/inspectors'),$token)->assertForbidden();
        [, $outside]=$this->fixture();
        $outsideToken=$this->token($outside);
        $this->requestApi('GET',$this->path($outside,'/follow-ups/'.$finding),$outsideToken)->assertNotFound();
        $this->requestApi('POST',$path.'/reinspect',$ownerToken,['operation_id'=>(string)Str::uuid(),'inspector_id'=>$outside->user_id,'note'=>'Invalid assignment'])->assertUnprocessable();
        $this->assertDatabaseCount('inspection_rechecks',0);
    }

    public function test_followup_na_reinspection_keeps_anomaly_open(): void
    {
        [$m,$owner,,$qr,$q,$token,,$finding]=$this->approvedAnomaly();
        $ownerToken=$this->token($owner);$path=$this->path($owner,'/follow-ups/'.$finding);
        $recheck=$this->requestApi('POST',$path.'/reinspect',$ownerToken,['operation_id'=>(string)Str::uuid(),'inspector_id'=>$m->user_id,'note'=>'Check again'])->assertOk()->json('data.recheck_task_id');
        $e=$this->requestApi('POST',$this->path($m,'/tasks/'.$recheck.'/start'),$token,$this->startPayload($qr))->assertOk()->json('data.execution_id');
        $exec=$this->path($m,'/executions/'.$e);
        $rev=$this->requestApi('GET',$exec,$token)->assertOk()->json('data.revision');
        $rev=$this->requestApi('PUT',$exec.'/draft',$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'na']])->assertOk()->json('data.revision');
        $new=$this->requestApi('POST',$exec.'/submit',$token,$this->startPayload($qr,['revision'=>$rev]))->assertOk()->json('data.submission_id');
        $this->asMember($owner);app(\App\Services\InspectionSubmission::class)->review($recheck,$new,'approve',null);
        $this->assertDatabaseHas('corrective_findings',['id'=>$finding,'status'=>'open']);
        $this->assertDatabaseCount('inspection_finding_resolutions',0);
    }

    public function test_followup_web_page_and_retired_navigation_are_not_accessible_as_legacy(): void
    {
        [$m,$owner,,,,,,$finding]=$this->approvedAnomaly();
        $this->asMember($owner);
        $this->get('/app/'.$owner->tenant_id.'/inspection-follow-ups')->assertOk()->assertSee('Condition');
        $this->assertContains($this->get('/app/'.$owner->tenant_id.'/corrective-findings')->getStatusCode(),[403,404]);
        $this->get('/app/'.$owner->tenant_id.'/kpi-dashboard')->assertForbidden();
    }

    public function test_inspection_report_pending_anomaly_only_enters_history_after_supervisor_approval(): void
    {
        [$m,$owner,$task,$qr,$q,,$token,$e,$path,$rev]=$this->started();
        $rev=$this->requestApi('PUT',$path.'/draft',$token,['operation_id'=>(string)Str::uuid(),'revision'=>$rev,'answers'=>[$q->id=>'fail']])->assertOk()->json('data.revision');
        $sid=$this->requestApi('POST',$path.'/submit',$token,$this->startPayload($qr,['revision'=>$rev]))->assertOk()->json('data.submission_id');
        $this->asMember($owner);
        $svc=app(\App\Services\InspectionReports::class);$asset=Asset::query()->findOrFail($task->asset_id);
        config(['inspectra-public-qr.enabled'=>true]);
        $qrSvc=app(AssetQrService::class);$qrSvc->setPublic($asset,true);$qrSvc->setPublicResults($asset,true);
        $identity=\App\Models\AssetQrIdentity::query()->where('asset_id',$asset->id)->firstOrFail();
        $proof=\App\Services\AssetQrPayload::proof($identity->id,$identity->token);
        $stats=$svc->fitness();$this->assertSame(1,$stats['stats']['never']);$this->assertSame(0,$stats['stats']['attention']);
        $this->assertSame(1,$stats['pending']['count']);$this->assertSame([],$svc->annualDocument('','',2026)['sections']);
        $this->assertSame([],app(\App\Services\PublicAssetQr::class)->lookup($identity->id,$proof)['history']);
        $supervisor=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'supervisor']);
        $this->asMember($supervisor);app(\App\Services\InspectionSubmission::class)->review($task->id,$sid,'approve','Checked failed component');
        $stats=$svc->fitness();$this->assertSame(1,$stats['stats']['attention']);$this->assertSame(0,$stats['pending']['count']);
        $this->assertSame(1,$stats['rows'][0]['fail']);$this->assertSame(1,$stats['rows'][0]['open_findings']);
        $this->assertSame('attention',app(\App\Services\PublicAssetQr::class)->lookup($identity->id,$proof)['history'][0]['result']);
        $this->requestApi('GET',$this->path($m,'/assets/'.$asset->id.'/inspection-profile'),$token)
            ->assertOk()->assertJsonPath('data.history.0.result','attention');
    }

    public function test_inspection_report_counts_unique_assets_and_keeps_repair_distinct_from_approved_result(): void
    {
        [$m,$owner,$task, , , ,$sid,$finding]=$this->approvedAnomaly();
        $this->asMember($owner);$svc=app(\App\Services\InspectionReports::class);
        $a=Asset::query()->findOrFail($task->asset_id);
        Asset::create(['asset_type_id'=>$a->asset_type_id,'area_id'=>$a->area_id,'code'=>'SECOND','name'=>'Not inspected']);
        $data=$svc->fitness($a->type->asset_category_id);
        $this->assertSame(2,$data['stats']['total']);$this->assertSame(1,$data['stats']['attention']);$this->assertSame(1,$data['stats']['never']);
        app(\App\Services\InspectionFollowUp::class)->markRepaired($finding,'Component replaced');
        $data=$svc->fitness();$this->assertSame(1,$data['stats']['attention']);$this->assertSame(0,$data['rows'][0]['open_findings']);
        $this->assertSame($sid,$data['rows'][0]['submission_id']);
        $this->assertSame(1,array_column(app(\App\Services\HomeDashboard::class)->tenant()['metrics'],'value','key')['assets_attention']);
    }

    public function test_inspection_report_annual_grouped_print_and_real_excel_pdf(): void
    {
        [$m,$owner,$task, ,$question]=$this->approvedAnomaly();
        $this->asMember($owner);$svc=app(\App\Services\InspectionReports::class);$asset=Asset::query()->findOrFail($task->asset_id);
        $d=$svc->annualDocument('',$asset->code,2026);$this->assertCount(1,$d['sections']);
        $s=$d['sections'][0];$this->assertContains($question->label,$s['headers']);
        $this->assertStringContainsString($asset->code,$s['heading']);$this->assertSame('14/12/2026',$s['rows'][0][0]);
        $this->assertSame(\App\Support\Ui\InspectionExecutionLabels::state('fail'),$s['rows'][0][1]);
        $this->assertSame([], $svc->annualDocument('',$asset->code,2025)['sections']);
        $this->get('/app/'.$owner->tenant_id.'/inspection-reports?asset='.$asset->id)->assertOk()->assertSee($asset->code);
        $url='/app/'.$owner->tenant_id.'/inspection-report';$payload=['mode'=>'annual','asset_code'=>$asset->code,'year'=>2026,'category'=>''];
        $this->post($url,$payload+['format'=>'print'])->assertOk()->assertSee($question->label)->assertSee($asset->code)->assertSee('14/12/2026')->assertHeader('Referrer-Policy','no-referrer');
        $xlsx=$this->post($url,$payload+['format'=>'xlsx'])->assertOk()->assertHeader('Content-Type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith("PK\x03\x04",$xlsx->getContent());$this->assertStringContainsString('inlineStr',$xlsx->getContent());
        $pdf=$this->post($url,['mode'=>'unfit','format'=>'pdf','category'=>''])->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-1.4',$pdf->getContent());$this->assertStringContainsString('/MediaBox [0 0 842 595]',$pdf->getContent());
        $this->assertStringContainsString('%%EOF',$pdf->getContent());
    }

    public function test_inspection_reports_deny_foreign_tenant_viewer_and_missing_export_entitlement(): void
    {
        [$m,$owner]=$this->taskFixture(false,10000000,['reports.xlsx']);
        config(['inspectra-commercial.enforce'=>true]);
        $this->asMember($owner);$url='/app/'.$owner->tenant_id.'/inspection-report';
        $this->post($url,['mode'=>'unfit','format'=>'xlsx'])->assertForbidden();
        $this->asMember($m);$this->post($url,['mode'=>'unfit','format'=>'pdf'])->assertForbidden();
        $viewer=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'viewer']);
        $this->asMember($viewer);$this->post($url,['mode'=>'unfit','format'=>'pdf'])->assertForbidden();
        [, $outside]=$this->fixture('owner');$this->asMember($outside);
        $this->post($url,['mode'=>'unfit','format'=>'pdf'])->assertForbidden();
    }

    public function test_offline_review_livewire_open_and_complete_without_selected_property_collision(): void
    {
        [$m,$owner,$task,$qr,$q]=$this->taskFixture();
        $token=$this->token($m);$path=$this->path($m,'/field/offline');
        $permit=$this->requestApi('POST',$path,$token,['request_id'=>(string)Str::uuid(),'kind'=>'inspection','task_id'=>$task->id])->assertOk()->json('data.id');
        $this->travelTo(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 05:01:00','UTC'));
        $this->requestApi('POST',$path.'/'.$permit.'/sync',$token,$this->offlinePayload($qr,[$q->id=>'fail']))->assertOk();
        $this->asMember($owner);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('app'));
        \Filament\Facades\Filament::setTenant($owner->tenant);
        \Livewire\Livewire::test(\App\Filament\Tenant\Pages\OfflineReview::class)
            ->call('open',$permit)->assertSet('selected',$permit)->assertSee($q->label)
            ->set('note','Evidence reviewed')->call('decide','accepted')->assertSee('Evidence reviewed');
        $this->assertDatabaseHas('offline_field_reports',['id'=>$permit,'status'=>'accepted']);
        $this->assertDatabaseCount('inspection_submissions',0);
    }

    public function test_inspection_table_writer_escapes_user_data_and_builds_paginated_documents(): void
    {
        $writer=app(\App\Services\InspectionTableWriter::class);
        $doc=['title'=>'Report','company'=>'Example','period'=>'2026','summary'=>'One','disclaimer'=>'Approved record only',
            'sections'=>[['heading'=>'APAR (A)','headers'=>['Date','Notes'],'rows'=>[['01/01/2026','=SUM(1,2) <tag>'],['02/01/2026',str_repeat('Long note (private) ',250)]]]]];
        $xlsx=$writer->encode($doc,'xlsx');$this->assertStringContainsString('=SUM(1,2) &lt;tag&gt;',$xlsx);
        $this->assertStringNotContainsString('<f>',$xlsx);
        $pdf=$writer->encode($doc,'pdf');$this->assertStringContainsString('APAR \\(A\\)',$pdf);
        $this->assertStringContainsString('xref',$pdf);
    }
}
