<?php

namespace Tests\Feature;

use App\Models\{Asset,AssetCategory,AssetType,Area,Building,Floor,Site,TenantMembership,InspectionTemplate,InspectionTemplateVersion,InspectionQuestion,InspectionAssignment,InspectionSchedule,ScheduleAsset,InspectionTask,LocationGeofence};
use App\Services\{AssetQrService,AssetQrPayload,AssetQrLabels,PublicAssetQr,InspectionTemplateLifecycle,InspectionTaskAssignment,InspectionExecutionLifecycle,InspectionDraft,InspectionSubmission};
use App\Support\Ui\TenantBrandingAssets;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\{Artisan,DB,Storage};
use Tests\TestCase;

final class PublicAssetQrTest extends TestCase
{
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate',['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
        config(['app.url'=>'http://localhost','inspectra-public-qr.enabled'=>true,'inspectra-commercial.enforce'=>false]);
    }

    private function login(TenantMembership $m): void {
        $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id);
    }
    private function guest(): void {
        auth()->guard('web')->logout();
        app(TenantContext::class)->clear();
    }
    private function fixture(): array {
        $m=TenantMembership::factory()->create(['role'=>'owner']);$this->login($m);
        DB::table('tenants')->where('id',$m->tenant_id)->update(['name'=>'Example Safety Company']);
        $s=Site::create(['code'=>'S','name'=>'Branch Alpha']);
        $b=Building::create(['site_id'=>$s->id,'code'=>'B','name'=>'Building Alpha']);
        $f=Floor::create(['building_id'=>$b->id,'code'=>'F','name'=>'Floor 2']);
        $area=Area::create(['floor_id'=>$f->id,'code'=>'A','name'=>'Restricted Area']);
        $cat=AssetCategory::create(['code'=>'C','name'=>'Safety']);
        $type=AssetType::create(['asset_category_id'=>$cat->id,'code'=>'T','name'=>'Fire extinguisher']);
        $a=Asset::create(['asset_type_id'=>$type->id,'area_id'=>$area->id,'code'=>'QR-001','name'=>'Portable extinguisher','serial_number'=>'PRIVATE-SERIAL','description'=>'PRIVATE-DESCRIPTION']);
        $qr=app(AssetQrService::class)->issue($a);
        return [$m,$a,$qr,$type];
    }
    private function url($qr): string { return AssetQrPayload::url((string)$qr->id,$qr->token); }
    private function path($qr): string { return parse_url($this->url($qr),PHP_URL_PATH); }
    private function publish($asset): void { app(AssetQrService::class)->setPublic($asset,true); }

    public function test_private_default_and_explicit_owner_public_enable(): void {
        [$m,$a,$qr]=$this->fixture();
        $this->assertFalse((bool)$qr->fresh()->public_enabled);
        $this->guest();$this->get($this->path($qr))->assertNotFound()->assertDontSee('Portable extinguisher');
        $this->login($m);$this->publish($a);
        $this->assertDatabaseHas('asset_qr_events',['asset_id'=>$a->id,'event'=>'public_enabled']);
        $this->guest();
        $r=$this->get($this->path($qr))->assertOk()->assertSee('Example Safety Company')->assertSee('QR-001')->assertSee('Portable extinguisher')->assertDontSee('PRIVATE-SERIAL')->assertDontSee('PRIVATE-DESCRIPTION')->assertDontSee('Restricted Area')->assertDontSee($qr->token);
        $this->assertStringContainsString('no-store',$r->headers->get('Cache-Control'));
        $r->assertHeader('Referrer-Policy','no-referrer')->assertHeader('X-Robots-Tag','noindex, nofollow, noarchive');
        $this->assertGuest();
    }

    public function test_disable_is_audited_and_does_not_change_internal_qr(): void {
        [$m,$a,$qr]=$this->fixture();$this->publish($a);
        app(AssetQrService::class)->setPublic($a,false);
        $this->assertDatabaseHas('asset_qr_events',['asset_id'=>$a->id,'event'=>'public_disabled']);
        $this->assertSame($a->id,app(AssetQrService::class)->resolve($this->url($qr))->id);
        $this->guest();$this->get($this->path($qr))->assertNotFound();
    }

    public function test_public_proof_does_not_contain_legacy_token_and_both_scan_formats_resolve(): void {
        [$m,$a,$qr]=$this->fixture();$url=$this->url($qr);
        $this->assertStringNotContainsString($qr->token,$url);
        $this->assertSame($a->id,app(AssetQrService::class)->resolve($url)->id);
        $this->assertSame($a->id,app(AssetQrService::class)->resolve('inspectra:v1:'.$qr->token)->id);
        $this->assertNull(AssetQrPayload::parse(str_replace('http://localhost','https://foreign.example',$url)));
        $this->assertNull(AssetQrPayload::parse($url.'?lang=id'));
        $this->assertNull(AssetQrPayload::parse(str_repeat('x',513)));
    }

    public function test_wrong_proof_and_cross_asset_proof_fail_closed(): void {
        [$m,$a,$qr]=$this->fixture();$this->publish($a);
        [, $other,$otherQr]=$this->fixture();$this->publish($other);
        $this->guest();
        $this->get('/asset-qr/'.$qr->id.'/'.str_repeat('0',64))->assertNotFound();
        $this->get('/asset-qr/'.$qr->id.'/'.AssetQrPayload::proof((string)$otherQr->id,$otherQr->token))->assertNotFound();
        $this->get($this->path($qr))->assertOk();
    }

    public function test_revoke_and_rotation_invalidate_old_public_url(): void {
        [$m,$a,$qr]=$this->fixture();$this->publish($a);$old=$this->path($qr);
        app(AssetQrService::class)->revoke($a);
        $this->guest();$this->get($old)->assertNotFound();
        $this->login($m);$new=app(AssetQrService::class)->regenerate($a);
        $this->guest();$this->get($old)->assertNotFound();$this->get($this->path($new))->assertOk();
    }

    public function test_inactive_asset_and_inactive_tenant_are_denied(): void {
        [$m,$a,$qr]=$this->fixture();$this->publish($a);$this->guest();
        DB::table('assets')->where('id',$a->id)->update(['is_active'=>false]);
        $this->get($this->path($qr))->assertNotFound();
        DB::table('assets')->where('id',$a->id)->update(['is_active'=>true]);
        DB::table('tenants')->where('id',$m->tenant_id)->update(['status'=>'suspended']);
        $this->get($this->path($qr))->assertNotFound();
    }

    public function test_global_switch_and_unmapped_enforcement_close_public_page(): void {
        [$m,$a,$qr]=$this->fixture();$this->publish($a);$this->guest();
        config(['inspectra-public-qr.enabled'=>false]);$this->get($this->path($qr))->assertNotFound();
        config(['inspectra-public-qr.enabled'=>true,'inspectra-commercial.enforce'=>true]);$this->get($this->path($qr))->assertNotFound();
    }

    public function test_admin_cannot_consent_to_public_sharing(): void {
        [$m,$a]=$this->fixture();$m->role='admin';$m->saveOrFail();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->publish($a);
    }

    public function test_other_tenant_owner_cannot_publish_asset(): void {
        [, $a]=$this->fixture();$this->fixture();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->publish($a);
    }

    public function test_label_has_actual_company_branch_floor_asset_and_embedded_logo(): void {
        [, $a]=$this->fixture();
        Storage::fake('local');
        $im=imagecreatetruecolor(60,30);ob_start();imagepng($im);$png=ob_get_clean();
        app(TenantBrandingAssets::class)->upload('logo',$png,0);
        $labels=app(AssetQrLabels::class);
        $data=$labels->preview($a);
        $this->assertSame('Example Safety Company',$data['company']);$this->assertSame('Branch Alpha',$data['site']);$this->assertSame('Floor 2',$data['floor']);
        $html=$labels->render([$a],'50x70',true);
        foreach (['Example Safety Company','Branch Alpha','Floor 2','Portable extinguisher','QR-001','data:image/png;base64,','data:image/svg+xml;base64,'] as $text) $this->assertStringContainsString($text,$html);
    }

    public function test_public_history_only_approved_scheduled_inspections_and_url_works_in_actual_lifecycle(): void {
        [$owner,$a,$qr,$type]=$this->fixture();$this->publish($a);
        $t=InspectionTemplate::create(['code'=>'T','name'=>'Routine']);
        $v=InspectionTemplateVersion::create(['template_id'=>$t->id,'version'=>1,'title'=>'Routine']);
        $q=InspectionQuestion::create(['version_id'=>$v->id,'key'=>'condition','label'=>'PRIVATE QUESTION','type'=>'pass_fail_na','position'=>1,'config'=>['allow_na'=>true]]);
        $v=app(InspectionTemplateLifecycle::class)->publish($v);
        $assignment=InspectionAssignment::create(['asset_type_id'=>$type->id,'version_id'=>$v->id]);
        $schedule=InspectionSchedule::create(['inspection_assignment_id'=>$assignment->id,'code'=>'M','name'=>'PRIVATE SCHEDULE','frequency'=>'monthly','timezone'=>'Asia/Jakarta','start_date'=>'2026-12-10']);
        ScheduleAsset::create(['schedule_id'=>$schedule->id,'asset_id'=>$a->id]);
        $task=InspectionTask::create(['schedule_id'=>$schedule->id,'asset_id'=>$a->id,'version_id'=>$v->id,'due_at'=>'2026-12-10 00:00:00']);
        $inspector=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'inspector']);
        app(InspectionTaskAssignment::class)->assign($task->id,$inspector->user_id);
        LocationGeofence::create(['asset_id'=>$a->id,'latitude'=>-7.8,'longitude'=>112,'radius_meters'=>50,'max_accuracy_meters'=>30]);
        $this->login($inspector);
        $sample=['latitude'=>-7.8,'longitude'=>112,'accuracy_meters'=>10,'captured_at'=>now('UTC')->toIso8601String()];
        $e=app(InspectionExecutionLifecycle::class)->start($task->id,$sample,$this->url($qr));
        session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$inspector->user_id,'expires'=>time()+1800]);
        app(InspectionDraft::class)->save($e->id,[$q->id=>'pass']);
        app(InspectionSubmission::class)->submit($e->id,$sample,$this->url($qr));
        $proof=AssetQrPayload::proof((string)$qr->id,$qr->token);
        $this->assertSame([],app(PublicAssetQr::class)->lookup($qr->id,$proof)['history']);
        $this->login($owner);
        $svc=app(InspectionSubmission::class);$svc->review($task->id,$svc->reviewData($task->id)['submission']->id,'approve','PRIVATE REVIEW NOTE');
        $this->guest();
        $data=app(PublicAssetQr::class)->lookup($qr->id,$proof);
        $this->assertCount(1,$data['history']);$this->assertSame(['date','reviewed'],array_keys($data['history'][0]));
        $this->get($this->path($qr).'?lang=en')->assertOk()->assertSee('Routine inspection history')->assertSee('Approved')
            ->assertDontSee('PRIVATE QUESTION')->assertDontSee('PRIVATE SCHEDULE')->assertDontSee('PRIVATE REVIEW NOTE')->assertDontSee($inspector->user->email);
        // Enabling the broader scope also preserves the approved scheduled record.
        $this->login($owner);app(AssetQrService::class)->setPublicResults($a,true);$this->guest();
        $expanded=app(PublicAssetQr::class)->lookup($qr->id,$proof);
        $this->assertCount(1,$expanded['history']);$this->assertSame('no_failed',$expanded['history'][0]['result']);
    }

    public function test_expanded_public_results_require_separate_owner_consent_and_reset_when_disabled(): void {
        [$owner,$asset,$qr]=$this->fixture();$service=app(AssetQrService::class);
        $this->publish($asset);$this->assertFalse($qr->fresh()->public_results_enabled);
        $service->setPublicResults($asset,true);$this->assertTrue($qr->fresh()->public_results_enabled);
        $this->assertDatabaseHas('asset_qr_events',['asset_id'=>$asset->id,'event'=>'results_enabled']);
        $service->setPublicResults($asset,false);$this->assertFalse($qr->fresh()->public_results_enabled);
        $this->assertDatabaseHas('asset_qr_events',['asset_id'=>$asset->id,'event'=>'results_disabled']);
        $service->setPublicResults($asset,true);$service->setPublic($asset,false);
        $this->assertFalse($qr->fresh()->public_results_enabled);
        $service->setPublic($asset,true);$this->assertFalse($qr->fresh()->public_results_enabled);
        $service->setPublicResults($asset,true);$url=$this->url($qr);
        $rotated=$service->regenerate($asset);
        $this->assertFalse($rotated->public_results_enabled);$this->assertNotSame($url,$this->url($rotated));
        $admin=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'admin']);$this->login($admin);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $service->setPublicResults($asset,true);
    }

    // Real manual assignment and execution, not a simulated approval.
    private function manualSetup(): array {
        [$owner,$asset,$qr,$type]=$this->fixture();$this->publish($asset);
        $template=InspectionTemplate::create(['code'=>'APAR','name'=>'APAR']);
        $version=InspectionTemplateVersion::create(['template_id'=>$template->id,'version'=>1,'title'=>'APAR']);
        $question=InspectionQuestion::create(['version_id'=>$version->id,'key'=>'condition','label'=>'PRIVATE QUESTION','type'=>'pass_fail_na','position'=>1,'config'=>['allow_na'=>true]]);
        $version=app(InspectionTemplateLifecycle::class)->publish($version);
        $assignment=InspectionAssignment::create(['asset_type_id'=>$type->id,'version_id'=>$version->id]);
        $inspector=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'inspector']);
        LocationGeofence::create(['asset_id'=>$asset->id,'latitude'=>-7.8,'longitude'=>112,'radius_meters'=>50,'max_accuracy_meters'=>30]);
        return [$owner,$asset,$qr,$assignment,$inspector,$question,$version];
    }

    private function manualTask($asset,$assignment,$inspector,string $date): InspectionTask {
        return app(\App\Services\ManualInspectionTasks::class)->create(['asset_id'=>$asset->id,'assignment_id'=>$assignment->id,'due_date'=>$date,'priority'=>'normal','assigned_user_id'=>$inspector->user_id]);
    }

    public function test_manual_approved_result_appears_only_after_opt_in_and_real_review(): void {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-14 10:00:00','UTC'));
        [$owner,$asset,$qr,$assignment,$inspector,$question]=$this->manualSetup();
        $task=$this->manualTask($asset,$assignment,$inspector,'2026-12-14');
        app(AssetQrService::class)->setPublicResults($asset,true);
        $proof=AssetQrPayload::proof((string)$qr->id,$qr->token);
        $this->login($inspector);
        $sample=['latitude'=>-7.8,'longitude'=>112,'accuracy_meters'=>10,'captured_at'=>now('UTC')->toIso8601String()];
        $e=app(InspectionExecutionLifecycle::class)->start($task->id,$sample,$this->url($qr));
        session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$inspector->user_id,'expires'=>time()+1800]);
        app(InspectionDraft::class)->save($e->id,[$question->id=>'fail']);
        app(InspectionSubmission::class)->submit($e->id,$sample,$this->url($qr));
        $this->assertSame([],app(PublicAssetQr::class)->lookup($qr->id,$proof)['history']);
        $this->login($owner);$service=app(InspectionSubmission::class);$submission=$service->reviewData($task->id)['submission'];
        $service->review($task->id,$submission->id,'approve','PRIVATE REVIEW NOTE');
        $this->guest();$data=app(PublicAssetQr::class)->lookup($qr->id,$proof);
        $this->assertTrue($data['resultsEnabled']);$this->assertSame([['date'=>'2026-12-14','reviewed'=>'2026-12-14','result'=>'attention','pass'=>0,'fail'=>1,'na'=>0]],$data['history']);
        $this->get($this->path($qr).'?lang=id')->assertOk()->assertSee('Perlu perhatian')->assertSee('2026-12-14')
            ->assertDontSee('PRIVATE QUESTION')->assertDontSee('PRIVATE REVIEW NOTE')->assertDontSee($inspector->user->email)->assertDontSee($submission->id)->assertDontSee($qr->token);
        $this->get($this->path($qr).'?lang=en')->assertOk()->assertSee('Needs attention')->assertSee('One-year inspection history');
        $this->login($owner);app(AssetQrService::class)->setPublicResults($asset,false);$this->guest();
        $this->assertSame([],app(PublicAssetQr::class)->lookup($qr->id,$proof)['history']);
        $this->travelBack();
    }

    /** Historical fixtures only: exact UTC window, approved latest revision, ordering and page boundary. */
    private function archivedResult($task,$inspector,$owner,string $date,array $summary,string $decision='approve',string $status='completed'): string {
        $tenant=$task->tenant_id;$execution=(string)\Illuminate\Support\Str::ulid();$sid=(string)\Illuminate\Support\Str::ulid();
        DB::table('inspection_tasks')->where('id',$task->id)->update(['status'=>$status]);
        DB::table('inspection_executions')->insert(['id'=>$execution,'tenant_id'=>$tenant,'task_id'=>$task->id,'version_id'=>$task->version_id,'inspector_id'=>$inspector->user_id,'status'=>$status,'template_snapshot'=>'{"questions":[]}','started_at'=>$date,'submitted_at'=>$date,'created_at'=>$date,'updated_at'=>$date]);
        DB::table('inspection_submissions')->insert(['id'=>$sid,'tenant_id'=>$tenant,'execution_id'=>$execution,'revision'=>1,'inspector_id'=>$inspector->user_id,'summary'=>json_encode($summary),'answer_manifest'=>'{}','submitted_at'=>$date]);
        DB::table('inspection_reviews')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$tenant,'submission_id'=>$sid,'reviewer_id'=>$owner->user_id,'decision'=>$decision,'notes'=>'PRIVATE HISTORY','reviewed_at'=>$date]);
        return $sid;
    }

    public function test_year_window_pagination_and_other_asset_and_returned_history_exclusion(): void {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-14 10:00:00','UTC'));
        [$owner,$asset,$qr,$assignment,$inspector]=$this->manualSetup();app(AssetQrService::class)->setPublicResults($asset,true);
        $pass=['pass'=>1,'fail'=>0,'na'=>0,'missing'=>0,'total'=>1,'score'=>100,'private'=>'PRIVATE SUMMARY'];
        // 26 approved rows including the exact tenant-local calendar boundary, oldest first fixtures.
        $this->archivedResult($this->manualTask($asset,$assignment,$inspector,'2025-12-14'),$inspector,$owner,'2025-12-13 17:00:00',$pass);
        for($i=1;$i<=25;$i++) {
            $day=sprintf('2026-11-%02d',$i);
            $this->archivedResult($this->manualTask($asset,$assignment,$inspector,$day),$inspector,$owner,$day.' 06:00:00',$pass);
        }
        $this->archivedResult($this->manualTask($asset,$assignment,$inspector,'2025-12-13'),$inspector,$owner,'2025-12-13 16:59:59',$pass);
        $this->archivedResult($this->manualTask($asset,$assignment,$inspector,'2026-12-15'),$inspector,$owner,'2026-12-15 06:00:00',$pass);
        $this->archivedResult($this->manualTask($asset,$assignment,$inspector,'2026-12-12'),$inspector,$owner,'2026-12-12 06:00:00',$pass,'return','in_progress');
        // Even an anomalous completed task cannot publish an older approval over a newer revision.
        $oldId=$this->archivedResult($this->manualTask($asset,$assignment,$inspector,'2026-12-11'),$inspector,$owner,'2026-12-11 06:00:00',$pass);
        $old=DB::table('inspection_submissions')->where('id',$oldId)->first();
        DB::table('inspection_submissions')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$old->tenant_id,'execution_id'=>$old->execution_id,'revision'=>2,'inspector_id'=>$old->inspector_id,'summary'=>json_encode($pass),'answer_manifest'=>'{}','submitted_at'=>'2026-12-11 07:00:00']);
        $other=Asset::create(['asset_type_id'=>$asset->asset_type_id,'area_id'=>$asset->area_id,'code'=>'OTHER','name'=>'OTHER ASSET']);
        $this->archivedResult($this->manualTask($other,$assignment,$inspector,'2026-12-13'),$inspector,$owner,'2026-12-13 06:00:00',$pass);
        $this->guest();$proof=AssetQrPayload::proof((string)$qr->id,$qr->token);$svc=app(PublicAssetQr::class);
        $first=$svc->lookup($qr->id,$proof);$second=$svc->lookup($qr->id,$proof,2);
        $this->assertCount(25,$first['history']);$this->assertTrue($first['more']);$this->assertSame('2026-11-25',$first['history'][0]['date']);
        $this->assertCount(1,$second['history']);$this->assertFalse($second['more']);$this->assertSame('2025-12-14',$second['history'][0]['date']);
        $this->assertSame('no_failed',$second['history'][0]['result']);
        $this->get($this->path($qr).'?lang=en&page=2')->assertOk()->assertSee('No scored items failed')->assertSee('2025-12-14')->assertDontSee('PRIVATE SUMMARY')->assertDontSee('PRIVATE HISTORY');
        $this->get($this->path($qr).'?page[]=2')->assertOk();
        $this->travelBack();
    }

    public function test_public_outcome_uses_counts_and_never_treats_approval_as_pass(): void {
        $counts=['pass'=>0,'fail'=>0,'na'=>1,'missing'=>0,'total'=>1];
        $this->assertSame('not_scored',PublicAssetQr::result(json_encode($counts))['result']);
        $this->assertSame('attention',PublicAssetQr::result(json_encode(['pass'=>1,'fail'=>1,'na'=>0,'missing'=>0,'total'=>2]))['result']);
        $this->assertSame('unavailable',PublicAssetQr::result('{"pass":100,"private":"SECRET"}')['result']);
        $this->assertSame('unavailable',PublicAssetQr::result(json_encode(['pass'=>2,'fail'=>0,'na'=>0,'missing'=>0,'total'=>1]))['result']);
    }

    public function test_public_get_has_no_mutating_endpoint(): void {
        [, $a,$qr]=$this->fixture();$this->publish($a);$this->guest();
        $this->post($this->path($qr),['name'=>'hacked'])->assertStatus(405);
        $this->assertDatabaseHas('assets',['id'=>$a->id,'name'=>'Portable extinguisher']);
    }

    public function test_bulk_public_consent_links_cards_and_disabling_preserve_internal_identity(): void {
        [$m,$a,$qr,$type]=$this->fixture();
        $b=Asset::create(['asset_type_id'=>$type->id,'area_id'=>$a->area_id,'code'=>'BULK-2','name'=>'Second extinguisher','serial_number'=>'SECRET-SECOND']);
        $qrB=app(AssetQrService::class)->issue($b);$bulk=app(\App\Services\BulkPublicQr::class);
        $ids=[$a->id,$b->id];
        $this->assertSame(2,$bulk->change($ids,'results'));
        $this->assertDatabaseHas('asset_qr_events',['asset_id'=>$a->id,'event'=>'results_enabled']);
        $this->assertDatabaseHas('asset_qr_events',['asset_id'=>$b->id,'event'=>'public_enabled']);
        $links=$this->responseBytes($bulk->links($ids));
        $this->assertStringContainsString($this->url($qr),$links);
        $this->assertStringContainsString($this->url($qrB),$links);
        foreach([$qr->token,$qrB->token,'PRIVATE-SERIAL','SECRET-SECOND','Restricted Area'] as $secret)$this->assertStringNotContainsString($secret,$links);
        $cards=$this->responseBytes($bulk->cards($ids));
        $this->assertStringContainsString('data:image/svg+xml;base64,',$cards);
        $this->assertStringContainsString($this->url($qr),$cards);
        $this->assertStringNotContainsString($qr->token,$cards);
        $this->assertSame(2,$bulk->change($ids,'disable_results'));
        $this->assertTrue((bool)$qr->fresh()->public_enabled);
        $this->assertFalse((bool)$qr->fresh()->public_results_enabled);
        $bulk->change($ids,'disable');
        $this->assertFalse((bool)$qrB->fresh()->public_enabled);
        $this->assertSame($a->id,app(AssetQrService::class)->resolve($this->url($qr))->id);
    }

    public function test_bulk_public_rolls_back_when_one_asset_not_eligible_and_denies_other_tenants(): void {
        [$m,$a,$qr,$type]=$this->fixture();
        $b=Asset::create(['asset_type_id'=>$type->id,'area_id'=>$a->area_id,'code'=>'BULK-INVALID','name'=>'No QR']);
        $bulk=app(\App\Services\BulkPublicQr::class);
        try{$bulk->change([$a->id,$b->id],'results');$this->fail('Must reject asset without identity.');}
        catch(\Illuminate\Database\Eloquent\ModelNotFoundException){}
        $this->assertFalse((bool)$qr->fresh()->public_enabled);
        $this->assertDatabaseMissing('asset_qr_events',['asset_id'=>$a->id,'event'=>'public_enabled']);
        [, $foreign]=$this->fixture();$this->login($m);
        try{$bulk->change([$a->id,$foreign->id],'enable');$this->fail('Must reject cross tenant.');}
        catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(404,$e->getStatusCode());}
        $admin=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'admin']);$this->login($admin);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $bulk->change([$a->id],'enable');
    }

    private function responseBytes(\Symfony\Component\HttpFoundation\StreamedResponse $r): string {
        ob_start();try{$r->sendContent();return ob_get_contents();}finally{ob_end_clean();}
    }

    public function test_asset_category_recap_and_approved_public_csv_exclude_private_and_unapproved_data(): void {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-14 10:00:00','UTC'));
        [$owner,$a,$qr,$assignment,$inspector]=$this->manualSetup();
        $type=$a->type;
        $empty=Asset::create(['asset_type_id'=>$type->id,'area_id'=>$a->area_id,'code'=>'EMPTY','name'=>'=HYPERLINK("bad")']);
        $otherCat=AssetCategory::create(['code'=>'OTHER','name'=>'Other']);
        $otherTy=AssetType::create(['asset_category_id'=>$otherCat->id,'code'=>'OTH','name'=>'Other type']);
        Asset::create(['asset_type_id'=>$otherTy->id,'area_id'=>$a->area_id,'code'=>'EXCLUDED','name'=>'Other category']);
        $s=['pass'=>0,'fail'=>1,'na'=>0,'missing'=>0,'total'=>1];
        $task=$this->manualTask($a,$assignment,$inspector,'2026-12-14');
        $this->archivedResult($task,$inspector,$owner,'2026-12-14 08:00:00',$s);
        $returned=$this->manualTask($a,$assignment,$inspector,'2026-12-13');
        $this->archivedResult($returned,$inspector,$owner,'2026-12-13 08:00:00',$s,'return','in_progress');
        app(AssetQrService::class)->setPublicResults($a,true);
        $svc=app(\App\Services\AssetRecap::class);
        $view=$svc->preview($type->asset_category_id,30);
        $this->assertSame(2,$view['total']);
        $rows=collect($view['rows'])->keyBy('code');
        $this->assertSame(1,$rows[$a->code]['stats']['approved']);
        $this->assertSame(1,$rows[$a->code]['stats']['attention']);
        $this->assertSame(0,$rows[$empty->code]['stats']['approved']);
        $csv=$this->responseBytes($svc->export($type->asset_category_id,30,'recap'));
        $this->assertStringContainsString('EMPTY',$csv);
        $this->assertStringContainsString("'=HYPERLINK",$csv);
        $this->assertStringNotContainsString('EXCLUDED',$csv);
        $this->assertStringContainsString('attention',$csv);
        $history=$this->responseBytes($svc->export($type->asset_category_id,30,'history'));
        $this->assertStringContainsString('2026-12-14 08:00:00',$history);
        $this->assertStringNotContainsString('2026-12-13 08:00:00',$history);
        $public=$this->responseBytes(app(\App\Services\BulkPublicQr::class)->history([$a->id]));
        $this->assertStringContainsString('attention',$public);
        foreach(['PRIVATE HISTORY','PRIVATE-SERIAL',$inspector->user->email,$qr->token,'2026-12-13'] as $secret)$this->assertStringNotContainsString($secret,$public);
        $this->travelBack();
    }

    public function test_asset_recap_export_requires_current_tenant_owner_and_plan(): void {
        [$m,$a]=$this->fixture();
        $svc=app(\App\Services\AssetRecap::class);
        config(['inspectra-commercial.enforce'=>true]);
        try{$svc->export('',30,'assets');$this->fail('Unmapped plan must deny export.');}
        catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(403,$e->getStatusCode());}
        config(['inspectra-commercial.enforce'=>false]);
        $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'inspector']);$this->login($other);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$svc->preview('',30);
    }

    public function test_operations_monitor_counts_latest_submissions_and_page_uses_polling(): void {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-14 10:00:00','UTC'));
        [$owner,$a,$qr,$assignment,$inspector]=$this->manualSetup();
        $s=['pass'=>0,'fail'=>1,'na'=>0,'missing'=>0,'total'=>1];
        $task=$this->manualTask($a,$assignment,$inspector,'2026-12-14');
        $this->archivedResult($task,$inspector,$owner,'2026-12-14 08:00:00',$s);
        $monitor=app(\App\Services\OperationsMonitor::class);
        $snapshot=$monitor->snapshot(7);
        $this->assertSame(1,$snapshot['iStats']['latest']);
        $this->assertSame(1,$snapshot['iStats']['approved']);
        $this->assertSame(1,$snapshot['iStats']['attention']);
        $this->assertSame($task->id,$snapshot['inspections']->first()->task_id);
        $this->assertStringContainsString('wire:poll.10s.visible',file_get_contents(resource_path('views/inspectra/operations-board.blade.php')));
        // A distinct tenant's second task must not appear.
        [$foreignOwner,$foreignAsset,,$foreignAssignment,$foreignInspector]=$this->manualSetup();
        $foreignTask=$this->manualTask($foreignAsset,$foreignAssignment,$foreignInspector,'2026-12-14');
        $this->archivedResult($foreignTask,$foreignInspector,$foreignOwner,'2026-12-14 08:00:00',$s);
        $this->login($owner);
        $this->assertSame(1,$monitor->snapshot(7)['iStats']['latest']);
        $this->login($inspector);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$monitor->snapshot(7);
    }

    public function test_owner_operations_and_recap_pages_and_asset_table_render(): void {
        [$owner,$asset]=$this->fixture();
        $base='/app/'.$owner->tenant_id;
        $this->get($base.'/operations-board')->assertOk()->assertSee(__('operations.board'))->assertSee('wire:poll.10s.visible',false);
        $this->get($base.'/asset-recap')->assertOk()->assertSee(__('operations.recap'))->assertSee($asset->code);
        $this->get($base.'/assets')->assertOk()->assertSee($asset->code);
        $viewer=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'viewer']);$this->login($viewer);
        $this->get($base.'/operations-board')->assertForbidden();
        $this->get($base.'/asset-recap')->assertForbidden();
    }
}
