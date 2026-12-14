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
        config(['inspectra-api.enabled'=>true,'inspectra-commercial.enforce'=>false,'inspectra-commercial.quota_enforce'=>false,'inspectra-commercial.storage_enforce'=>false]);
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
    public function test_findings_and_work_order_read_routes_are_available(): void
    {
        [, $m]=$this->fixture();$token=$this->token($m);
        $this->requestApi('GET',$this->path($m,'/findings'),$token)->assertOk()->assertJsonCount(0,'data');
        $this->requestApi('GET',$this->path($m,'/work-orders'),$token)->assertOk()->assertJsonCount(0,'data');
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
}
