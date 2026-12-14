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
    }

    public function test_public_get_has_no_mutating_endpoint(): void {
        [, $a,$qr]=$this->fixture();$this->publish($a);$this->guest();
        $this->post($this->path($qr),['name'=>'hacked'])->assertStatus(405);
        $this->assertDatabaseHas('assets',['id'=>$a->id,'name'=>'Portable extinguisher']);
    }
}
