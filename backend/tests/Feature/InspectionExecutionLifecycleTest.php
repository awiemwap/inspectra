<?php
namespace Tests\Feature;
use App\Models\{InspectionTemplate, InspectionTemplateVersion, InspectionQuestion, TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Artisan, DB};
use Tests\TestCase;
class InspectionExecutionLifecycleTest extends TestCase {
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
    private string $qr = '';
    private function fence($task): void { $this->qr='inspectra:v1:'.app(\App\Services\AssetQrService::class)->issue(\App\Models\Asset::findOrFail($task->asset_id))->token; \App\Models\LocationGeofence::create(['asset_id'=>$task->asset_id,'latitude'=>-7.8,'longitude'=>112,'radius_meters'=>50,'max_accuracy_meters'=>30]); }
    private function sample(array $extra=[]): array {return $extra+['latitude'=>-7.8,'longitude'=>112,'accuracy_meters'=>10,'captured_at'=>now('UTC')->toIso8601String()];}
    private function lifecycle() { return app(\App\Services\InspectionExecutionLifecycle::class); }
    public function test_start_and_resume(): void {
      [$task,$m]=$this->ready(); $this->fence($task); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m);
      $e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr); $this->assertSame('in_progress',$task->fresh()->status); $this->assertSame($task->version_id,$e->version_id); $this->assertSame('condition',$e->template_snapshot['questions'][0]['key']); $this->assertSame($e->id,$this->lifecycle()->start($task->id,$this->sample(),$this->qr)->id); $this->assertSame(1,\App\Models\InspectionExecution::count());
    }
    public function test_unassigned_denied(): void { [$task,$m]=$this->ready(); $this->fence($task); $this->loginInspector($m); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->lifecycle()->start($task->id,$this->sample(),$this->qr); }
    public function test_owner_cannot_start(): void { [$task,$m]=$this->ready(); $this->fence($task); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); $this->lifecycle()->start($task->id,$this->sample(),$this->qr); }
    public function test_started_task_cannot_be_reassigned(): void { [$task,$m]=$this->ready(); $this->fence($task); $owner=auth()->user(); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); $this->lifecycle()->start($task->id,$this->sample(),$this->qr); $this->actingAs($owner); app(TenantContext::class)->activate($owner,$task->tenant_id); $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,null); }

    public function test_denied_location_is_audited_without_starting(): void { [$task,$m]=$this->ready(); $this->fence($task); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); try {$this->lifecycle()->start($task->id,$this->sample(['latitude'=>-7.7]),$this->qr); $this->fail('Expected denial');} catch(\Illuminate\Validation\ValidationException $e){$this->assertSame('outside_geofence',$e->errors()['location'][0]);} $this->assertSame('pending',$task->fresh()->status); $this->assertSame(0,\App\Models\InspectionExecution::count()); $this->assertSame('denied',\App\Models\InspectionLocationEvent::firstOrFail()->validation_result); }
    public function test_missing_sample_denied(): void { [$task,$m]=$this->ready(); $this->fence($task); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); $this->expectException(\Illuminate\Validation\ValidationException::class); $this->lifecycle()->start($task->id); }
    public function test_resume_requires_fresh_location(): void { [$task,$m]=$this->ready(); $this->fence($task); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m); $this->lifecycle()->start($task->id,$this->sample(),$this->qr); try {$this->lifecycle()->start($task->id,$this->sample(['captured_at'=>'2020-01-01T00:00:00Z']),$this->qr); $this->fail('Expected denial');} catch(\Illuminate\Validation\ValidationException $e){$this->assertSame('stale_sample',$e->errors()['location'][0]);} $this->assertSame(1,\App\Models\InspectionExecution::count()); $this->assertSame(2,\App\Models\InspectionLocationEvent::count()); }

 public function test_missing_qr_denied(): void {[$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);try{$this->lifecycle()->start($task->id,$this->sample());$this->fail('Expected denial');}catch(\Illuminate\Validation\ValidationException $e){$this->assertSame('qr_required',$e->errors()['qr'][0]);}$this->assertSame('pending',$task->fresh()->status);$this->assertSame('denied',DB::table('inspection_qr_events')->value('result'));}
 public function test_wrong_qr_denied(): void {[$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$this->expectException(\Illuminate\Validation\ValidationException::class);$this->lifecycle()->start($task->id,$this->sample(),'inspectra:v1:'.str_repeat('0',64));}
 public function test_location_only_policy(): void {[$task,$m]=$this->ready();$this->fence($task);DB::table('tenants')->where('id',$task->tenant_id)->update(['inspection_qr_policy'=>'location_only']);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$this->lifecycle()->start($task->id,$this->sample());$this->assertSame('skipped',DB::table('inspection_qr_events')->value('result'));}

 public function test_checklist_snapshot_available_to_assigned_inspector(): void {
  [$task,$m]=$this->ready(); $this->fence($task); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m);
  $e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  $this->assertSame($e->template_snapshot,app(\App\Services\InspectionChecklist::class)->snapshot($e));
 }
 public function test_checklist_denied_to_other_inspector(): void {
  [$task,$m]=$this->ready(); $this->fence($task); $other=TenantMembership::factory()->create(['tenant_id'=>$task->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]); app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id); $this->loginInspector($m);
  $e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr); $this->loginInspector($other);
  $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class); app(\App\Services\InspectionChecklist::class)->snapshot($e);
 }

 public function test_draft_persists_and_scores(): void {
  [$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);
  $e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);
  $id=$e->template_snapshot['questions'][0]['id'];$d=app(\App\Services\InspectionDraft::class);
  $this->assertEquals(0,$d->save($e->id,[$id=>'fail'])['score']);$this->assertSame('fail',$d->load($e->id)[$id]);
  $this->assertEquals(100,$d->save($e->id,[$id=>'pass'])['score']);$this->assertSame(1,\App\Models\InspectionAnswer::count());
  $this->assertNull($d->save($e->id,[$id=>'na'])['score']);
 }
 public function test_draft_rejects_unknown_question(): void {
  $this->expectException(\Illuminate\Validation\ValidationException::class);app(\App\Services\InspectionDraft::class)->evaluate(['questions'=>[]],['foreign'=>'pass']);
 }
 public function test_draft_requires_grant(): void {
  [$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);session()->forget('inspectra.checklist.'.$e->id);
  $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);app(\App\Services\InspectionDraft::class)->save($e->id,[]);
 }
 public function test_evidence_invalid_image_rejected(): void {
  $this->expectException(\Illuminate\Validation\ValidationException::class);
  app(\App\Services\InspectionEvidence::class)->encode('data:image/png;base64,AAAA','photo');
 }
 public function test_evidence_persistence_and_draft_protection(): void {
  $this->activate();$v=$this->version($this->template());$q=$this->question($v);$photo=InspectionQuestion::create(['version_id'=>$v->id,'key'=>'photo','label'=>'Photo','type'=>'photo','position'=>2,'config'=>[]]);$v=$this->service()->publish($v);$t=$this->type();$a=\App\Models\InspectionAssignment::create(['asset_type_id'=>$t->id,'version_id'=>$v->id]);$asset=$this->asset($t);$s=$this->schedule($a);$this->link($s,$asset);$task=$this->task($s,$asset,$v);$m=TenantMembership::factory()->create(['tenant_id'=>$task->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);
  $im=imagecreatetruecolor(20,20);ob_start();imagepng($im);$data='data:image/png;base64,'.base64_encode(ob_get_clean());$svc=app(\App\Services\InspectionEvidence::class);$svc->store($e->id,$photo->id,$data);$d=app(\App\Services\InspectionDraft::class);$ev=$d->load($e->id)[$photo->id];$this->assertSame(hash('sha256',base64_decode($ev['data'])),$ev['sha256']);$this->assertSame(2,$d->save($e->id,[$q->id=>'pass',$photo->id=>null])['answered']);$this->assertSame($ev,$d->load($e->id)[$photo->id]);$svc->store($e->id,$photo->id,null);$this->assertNull($d->load($e->id)[$photo->id]);
 }
 public function test_provisional_findings_follow_saved_draft(): void {
  [$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);
  $e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);
  $id=$e->template_snapshot['questions'][0]['id'];$d=app(\App\Services\InspectionDraft::class);
  $r=$d->save($e->id,[$id=>'fail']);$this->assertCount(1,$r['findings']);$this->assertSame('failed_check',$r['findings'][0]['reason']);
  $this->assertSame($r['findings'],$d->evaluate($e->template_snapshot,$d->load($e->id))['findings']);
  $this->assertSame([], $d->save($e->id,[$id=>'pass'])['findings']);
  $this->assertSame([], $d->save($e->id,[$id=>'na'])['findings']);
  $this->assertSame('in_progress',$task->fresh()->status);
 }
 public function test_finding_detection_reference_rules(): void {
  $questions=[];$values=[];
  foreach ([['boolean',['expected'=>'yes'],'no','unexpected_boolean'],['number',['min'=>12,'max'=>18],8,'below_minimum'],['number',['min'=>12,'max'=>18],20,'above_maximum'],['date',['min_date'=>'2026-01-01'],'2025-01-01','before_minimum_date'],['date',['max_date'=>'2026-12-31'],'2027-01-01','after_maximum_date'],['number',['min'=>12],12,null],['pass_fail_na',[],'na',null],['pass_fail_na',[],null,null],['severity',[],'critical',null]] as $i=>$row) {
   $id='q'.$i;$questions[]=['id'=>$id,'label'=>$id,'position'=>$i+1,'type'=>$row[0],'config'=>$row[1],'is_required'=>true];$values[$id]=$row[2];
  }
  $r=app(\App\Services\InspectionDraft::class)->evaluate(['questions'=>$questions],$values);
  $this->assertSame(['unexpected_boolean','below_minimum','above_maximum','before_minimum_date','after_maximum_date'],array_column($r['findings'],'reason'));
  $this->assertSame($r['fail'],count($r['findings']));$this->assertSame(1,$r['missing']);
 }

 public function test_submission_and_review_revision(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);$d=app(\App\Services\InspectionDraft::class);$d->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);$this->assertSame('submitted',$task->fresh()->status);$this->assertSame(1,DB::table('inspection_findings')->count());
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$sid=$svc->reviewData($task->id)['submission']->id;$svc->review($task->id,$sid,'return','Correct answer');$this->assertSame('in_progress',$task->fresh()->status);
  $this->loginInspector($m);$this->lifecycle()->start($task->id,$this->sample(),$this->qr);session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);$d->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'pass']);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$sid=$svc->reviewData($task->id)['submission']->id;$svc->review($task->id,$sid,'approve',null);$this->assertSame('completed',$task->fresh()->status);$this->assertSame(2,DB::table('inspection_submissions')->count());$this->assertSame(2,DB::table('inspection_reviews')->count());
 }
 public function test_submission_requires_complete_saved_answers(): void {
  [$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);$this->expectException(\Illuminate\Validation\ValidationException::class);app(\App\Services\InspectionSubmission::class)->submit($e->id,$this->sample(),$this->qr);
 }

 public function test_history_visibility_and_revision(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  $h=app(\App\Services\InspectionHistory::class);$this->assertSame(0,$h->tasks()->count());
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  $data=$h->detail($task->id);$this->assertCount(1,$data['revisions']);$this->assertFalse($data['audit']);$this->assertCount(1,$data['revisions'][0]['findings']);
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$svc->review($task->id,$svc->reviewData($task->id)['submission']->id,'approve',null);$data=$h->detail($task->id);$this->assertTrue($data['audit']);$this->assertCount(1,$data['trend']);$this->assertSame('approve',$data['revisions'][0]['review']->decision);
  $other=TenantMembership::factory()->create(['tenant_id'=>$task->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);$this->loginInspector($other);$this->assertSame(0,$h->tasks()->count());$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);$h->detail($task->id);
 }
 public function test_history_cross_tenant_denied(): void {
  [$task,$m]=$this->ready();$this->activate();$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);app(\App\Services\InspectionHistory::class)->detail($task->id);
 }

 public function test_duplicate_submission_and_locked_draft(): void {
  [$task,$m]=$this->ready();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  $grant=['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800];session()->put('inspectra.checklist.'.$e->id,$grant);$d=app(\App\Services\InspectionDraft::class);$qid=$e->template_snapshot['questions'][0]['id'];$d->save($e->id,[$qid=>'pass']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,$grant);
  foreach([fn()=>$svc->submit($e->id,$this->sample(),$this->qr),fn()=>$d->save($e->id,[$qid=>'fail'])] as $attempt){try{$attempt();$this->fail('Expected denial');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $ex){$this->assertContains($ex->getStatusCode(),[403,409]);}}
  $this->assertSame(1,DB::table('inspection_submissions')->count());$this->assertSame('pass',\App\Models\InspectionAnswer::firstOrFail()->value);
 }
 public function test_stale_review_cannot_approve_new_revision(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  $grant=['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800];session()->put('inspectra.checklist.'.$e->id,$grant);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'pass']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$old=$svc->reviewData($task->id)['submission']->id;$svc->review($task->id,$old,'return','Recheck');
  $this->loginInspector($m);$this->lifecycle()->start($task->id,$this->sample(),$this->qr);session()->put('inspectra.checklist.'.$e->id,$grant);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);try{$svc->review($task->id,$old,'approve',null);$this->fail('Expected stale revision denial');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $ex){$this->assertSame(409,$ex->getStatusCode());}$this->assertSame('submitted',$task->fresh()->status);$this->assertSame(1,DB::table('inspection_reviews')->count());
 }

 public function test_corrective_findings_created_only_on_approval_and_idempotent(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->assertSame(0,DB::table('corrective_findings')->count());
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$svc->review($task->id,$svc->reviewData($task->id)['submission']->id,'approve',null);
  $this->assertSame(1,DB::table('corrective_findings')->count());$f=\App\Models\CorrectiveFinding::firstOrFail();$this->assertSame('open',$f->status);$this->assertSame('unclassified',$f->severity);
  $this->assertSame(0,app(\App\Services\CorrectiveFindingFoundation::class)->synchronize($task->id));$this->assertSame(1,DB::table('inspection_findings')->count());
  $this->activate();$this->assertSame(0,\App\Models\CorrectiveFinding::count());$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);app(\App\Services\CorrectiveFindingFoundation::class)->synchronize($task->id);
 }
 public function test_corrective_findings_reject_unapproved_task(): void {
  [$task,$m]=$this->ready();$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);app(\App\Services\CorrectiveFindingFoundation::class)->synchronize($task->id);
 }
 public function test_finding_registry_visibility(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->assertSame(0,DB::table('corrective_findings')->count());
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$svc->review($task->id,$svc->reviewData($task->id)['submission']->id,'approve',null);
  $this->assertSame(1,DB::table('corrective_findings')->count());$f=\App\Models\CorrectiveFinding::firstOrFail();$this->assertSame('open',$f->status);$this->assertSame('unclassified',$f->severity);
  $this->assertSame(0,app(\App\Services\CorrectiveFindingFoundation::class)->synchronize($task->id));$this->assertSame(1,DB::table('inspection_findings')->count());
  $registry=app(\App\Services\CorrectiveFindingRegistry::class);
  $this->assertSame(1,$registry->query()->count());$this->assertSame($task->id,$registry->detail($f->id)['finding']->task_id);
  $this->loginInspector($m);$this->assertSame(1,$registry->query()->count());
  $other=TenantMembership::factory()->create(['tenant_id'=>$task->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);$this->loginInspector($other);$this->assertSame(0,$registry->query()->count());
  $this->activate();$this->assertSame(0,$registry->query()->count());$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);$registry->detail($f->id);
 }
 public function test_risk_assessment_revision_and_authorization(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->assertSame(0,DB::table('corrective_findings')->count());
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$svc->review($task->id,$svc->reviewData($task->id)['submission']->id,'approve',null);
  $this->assertSame(1,DB::table('corrective_findings')->count());$f=\App\Models\CorrectiveFinding::firstOrFail();$this->assertSame('open',$f->status);$this->assertSame('unclassified',$f->severity);
  $this->assertSame(0,app(\App\Services\CorrectiveFindingFoundation::class)->synchronize($task->id));$this->assertSame(1,DB::table('inspection_findings')->count());
  $risk=app(\App\Services\FindingRiskAssessment::class);
  $risk->classify($f->id,3,4,'High risk',0);$this->assertSame('high',$f->fresh()->severity);
  $risk->classify($f->id,5,5,'Reassessment',1);$this->assertSame('critical',$f->fresh()->severity);$this->assertCount(2,$risk->history($f->id));
  try{$risk->classify($f->id,1,1,'Stale',1);$this->fail('Expected stale denial');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $ex){$this->assertSame(409,$ex->getStatusCode());}
  try{$risk->classify($f->id,6,1,'Invalid',2);$this->fail('Expected validation');}catch(\Illuminate\Validation\ValidationException $ex){$this->assertArrayHasKey('likelihood',$ex->errors());}
  $this->loginInspector($m);$this->assertCount(2,$risk->history($f->id));$this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);$risk->classify($f->id,1,1,'Denied',2);
 }
 public function test_risk_matrix_boundaries(): void {
 foreach([1=>'low',4=>'low',5=>'medium',11=>'medium',12=>'high',19=>'high',20=>'critical',25=>'critical'] as $score=>$severity)$this->assertSame($severity,\App\Services\FindingRiskAssessment::severity($score));
 }
 public function test_action_plan_revision_and_independent_approval(): void {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);app(\App\Services\InspectionTaskAssignment::class)->assign($task->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($task->id,$this->sample(),$this->qr);
  session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
  $this->assertSame(0,DB::table('corrective_findings')->count());
  $this->actingAs($owner);app(TenantContext::class)->activate($owner,$task->tenant_id);$svc->review($task->id,$svc->reviewData($task->id)['submission']->id,'approve',null);
  $this->assertSame(1,DB::table('corrective_findings')->count());$f=\App\Models\CorrectiveFinding::firstOrFail();$this->assertSame('open',$f->status);$this->assertSame('unclassified',$f->severity);
  $this->assertSame(0,app(\App\Services\CorrectiveFindingFoundation::class)->synchronize($task->id));$this->assertSame(1,DB::table('inspection_findings')->count());
  $risk=app(\App\Services\FindingRiskAssessment::class);$risk->classify($f->id,3,4,'Risk',0);
  $svc=app(\App\Services\FindingActionPlanning::class);$data=array_fill_keys($svc::FIELDS,'Test plan');$svc->save($f->id,$data,0,1);
  $this->assertCount(1,$svc->history($f->id));
  try{$svc->approve($f->id,1,1);$this->fail('Self approval');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $ex){$this->assertSame(403,$ex->getStatusCode());}
  $other=TenantMembership::factory()->create(['tenant_id'=>$task->tenant_id,'role'=>\App\Enums\TenantRole::Supervisor]);$user=\App\Models\User::findOrFail($other->user_id);$this->actingAs($user);app(TenantContext::class)->activate($user,$task->tenant_id);
  $svc->approve($f->id,1,1);$this->assertNotNull($svc->history($f->id)[0]->approval);
  $risk->classify($f->id,4,5,'New risk',1);
  try{$svc->approve($f->id,1,2);$this->fail('Stale risk');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $ex){$this->assertSame(409,$ex->getStatusCode());}
  $svc->save($f->id,$data,1,2);$this->assertCount(2,$svc->history($f->id));$this->assertNull($svc->history($f->id)[0]->approval);
  $this->loginInspector($m);$this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);$svc->save($f->id,$data,2,2);
 }

 private function bulkFixture(): array {
  [$task,$m]=$this->ready();$owner=auth()->user();$this->fence($task);$second=$this->extra($task,'2027-01-10 00:00:00');
  foreach([$task,$second] as $t){
   app(\App\Services\InspectionTaskAssignment::class)->assign($t->id,$m->user_id);$this->loginInspector($m);$e=$this->lifecycle()->start($t->id,$this->sample(),$this->qr);
   session()->put('inspectra.checklist.'.$e->id,['tenant'=>$e->tenant_id,'user'=>(int)$m->user_id,'expires'=>time()+1800]);app(\App\Services\InspectionDraft::class)->save($e->id,[$e->template_snapshot['questions'][0]['id']=>'fail']);$svc=app(\App\Services\InspectionSubmission::class);$svc->submit($e->id,$this->sample(),$this->qr);
   $this->actingAs($owner);app(TenantContext::class)->activate($owner,$t->tenant_id);$svc->review($t->id,$svc->reviewData($t->id)['submission']->id,'approve',null);
  }
  return [\App\Models\CorrectiveFinding::orderBy('id')->pluck('id')->all(),$m];
 }
 public function test_bulk_risk_and_plan_preserve_individual_revisions(): void {
  [$ids,$m]=$this->bulkFixture();$bulk=app(\App\Services\BulkFindingPlanning::class);$this->assertCount(2,$ids);
  $rows=$bulk->preview($ids);$this->assertSame(2,$bulk->apply($rows,'risk',['likelihood'=>3,'impact'=>4,'notes'=>'Reviewed each','confirmed'=>true]));
  $this->assertSame(2,DB::table('finding_risk_assessments')->count());
  $rows=$bulk->preview($ids);$input=array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Reviewed plan')+['confirmed'=>true];
  $this->assertSame(2,$bulk->apply($rows,'plan',$input));$this->assertSame(2,DB::table('finding_action_plans')->count());$this->assertSame(0,DB::table('finding_action_plan_approvals')->count());
  $this->loginInspector($m);$this->expectException(AuthorizationException::class);$bulk->apply($rows,'plan',$input);
 }
 public function test_bulk_stale_revision_rolls_back_entire_batch(): void {
  [$ids]=$this->bulkFixture();$bulk=app(\App\Services\BulkFindingPlanning::class);$rows=$bulk->preview($ids);
  app(\App\Services\FindingRiskAssessment::class)->classify($ids[1],1,1,'Changed',0);
  try{$bulk->apply($rows,'risk',['likelihood'=>5,'impact'=>5,'notes'=>'Batch','confirmed'=>true]);$this->fail('Expected stale denial');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
  $this->assertSame(1,DB::table('finding_risk_assessments')->count());$this->assertSame('unclassified',\App\Models\CorrectiveFinding::findOrFail($ids[0])->severity);
  $this->activate();$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);$bulk->preview($ids);
 }
 public function test_action_template_snapshot_and_tenant_isolation(): void {
 [$ids]=$this->bulkFixture();$svc=app(\App\Services\FindingActionTemplates::class);$data=array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Original')+['code'=>'REFILL','name'=>'Refill','is_active'=>true];$id=$svc->save(null,0,$data);$this->assertCount(1,$svc->listing());
 $bulk=app(\App\Services\BulkFindingPlanning::class);$bulk->apply($bulk->preview($ids),'risk',['likelihood'=>3,'impact'=>4,'notes'=>'Reviewed','confirmed'=>true]);$bulk->apply($bulk->preview($ids),'plan',$svc->content($id)+['confirmed'=>true]);
 $data['corrective_action']='Changed';$svc->save($id,1,$data);$this->assertSame('Original',app(\App\Services\FindingActionPlanning::class)->history($ids[0])[0]->corrective_action);$this->assertSame('Changed',$svc->content($id)['corrective_action']);$this->activate();$this->assertCount(0,$svc->listing());$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$svc->content($id);
 }
 public function test_action_template_deactivation_and_stale_revision(): void {
 [$ids,$m]=$this->bulkFixture();$svc=app(\App\Services\FindingActionTemplates::class);$data=array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Plan')+['code'=>'TEST','name'=>'Test','is_active'=>true];$id=$svc->save(null,0,$data);$data['is_active']=false;$svc->save($id,1,$data);$this->assertCount(0,$svc->listing());$this->assertCount(1,$svc->listing(false));try{$svc->save($id,1,$data);$this->fail('Expected stale denial');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}$this->loginInspector($m);$this->expectException(AuthorizationException::class);$svc->listing();
 }

 public function test_bulk_approval_independent_and_grouping(): void {
  [$ids,$m]=$this->bulkFixture();$bulk=app(\App\Services\BulkFindingPlanning::class);$bulk->apply($bulk->preview($ids),'risk',['likelihood'=>3,'impact'=>4,'notes'=>'Reviewed','confirmed'=>true]);$bulk->apply($bulk->preview($ids),'plan',array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Plan')+['confirmed'=>true]);
  $svc=app(\App\Services\BulkFindingApproval::class);$rows=$svc->preview($ids);$this->assertSame('Self approval',$rows[0]['eligibility']);
  try{$svc->approve($rows,true);$this->fail('Self approval');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(403,$e->getStatusCode());}
  $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>\App\Enums\TenantRole::Supervisor]);$user=\App\Models\User::findOrFail($other->user_id);$this->actingAs($user);app(TenantContext::class)->activate($user,$m->tenant_id);
  $rows=$svc->preview($ids);$this->assertSame('Eligible',$rows[0]['eligibility']);$this->assertCount(2,$svc->groups($rows,'severity')['high']);$this->assertSame(2,$svc->approve($rows,true));$this->assertSame(2,DB::table('finding_action_plan_approvals')->count());
  $this->loginInspector($m);$this->expectException(AuthorizationException::class);$svc->approve($rows,true);
 }
 public function test_bulk_approval_stale_rolls_back(): void {
  [$ids,$m]=$this->bulkFixture();$bulk=app(\App\Services\BulkFindingPlanning::class);$bulk->apply($bulk->preview($ids),'risk',['likelihood'=>3,'impact'=>4,'notes'=>'Reviewed','confirmed'=>true]);$bulk->apply($bulk->preview($ids),'plan',array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Plan')+['confirmed'=>true]);
  $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>\App\Enums\TenantRole::Supervisor]);$user=\App\Models\User::findOrFail($other->user_id);$this->actingAs($user);app(TenantContext::class)->activate($user,$m->tenant_id);
  $svc=app(\App\Services\BulkFindingApproval::class);$rows=$svc->preview($ids);app(\App\Services\FindingRiskAssessment::class)->classify($ids[1],5,5,'Changed',1);
  try{$svc->approve($rows,true);$this->fail('Stale');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
  $this->assertSame(0,DB::table('finding_action_plan_approvals')->count());$this->activate();$this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);$svc->preview($ids);
 }

 private function approvedWorkOrderFixture(): array {
  [$ids,$m]=$this->bulkFixture();$bulk=app(\App\Services\BulkFindingPlanning::class);$bulk->apply($bulk->preview($ids),'risk',['likelihood'=>3,'impact'=>4,'notes'=>'Reviewed','confirmed'=>true]);$bulk->apply($bulk->preview($ids),'plan',array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Plan')+['confirmed'=>true]);
  $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>\App\Enums\TenantRole::Supervisor]);$user=\App\Models\User::findOrFail($other->user_id);$this->actingAs($user);app(TenantContext::class)->activate($user,$m->tenant_id);$svc=app(\App\Services\BulkFindingApproval::class);$svc->approve($svc->preview($ids),true);return [$ids,$m];
 }
 public function test_grouped_work_order_assignment_and_start(): void {
  [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$rows=$svc->preview($ids);$input=['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true];$id=$svc->create($rows,$input);$this->assertCount(2,$svc->detail($id)['items']);$this->assertSame('high',$svc->detail($id)['order']->priority);
  try{$svc->create($rows,$input);$this->fail('Duplicate');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
  $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>\App\Enums\TenantRole::Inspector]);$svc->reassign($id,1,$other->user_id,'New PIC');$this->loginInspector($m);$this->assertCount(0,$svc->listing());$this->loginInspector($other);$svc->start($id,2);$this->assertSame('in_progress',$svc->detail($id)['order']->status);$this->assertCount(3,$svc->detail($id)['events']);$this->activate();$this->assertCount(0,$svc->listing());
 }
 public function test_grouped_work_order_stale_plan_rolls_back(): void {
  [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$rows=$svc->preview($ids);app(\App\Services\FindingRiskAssessment::class)->classify($ids[1],5,5,'Changed',1);
  try{$svc->create($rows,['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->fail('Stale');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}$this->assertSame(0,DB::table('work_orders')->count());$this->assertSame(0,DB::table('work_order_items')->count());
 }
 public function test_work_order_partial_completion(): void {
 [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->loginInspector($m);$svc->start($id,1);$items=array_column($svc->detail($id)['items'],'id');$this->evidenceFor($id,$items,'before');$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,$items,'start','',true);$this->evidenceFor($id,[$items[0]],'after');$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,[$items[0]],'complete','Repaired first',true);$d=$svc->detail($id);$this->assertSame(1,$d['progress']);$this->assertSame('in_progress',$d['order']->status);$this->evidenceFor($id,[$items[1]],'after');$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,[$items[1]],'complete','Repaired second',true);$d=$svc->detail($id);$this->assertSame(2,$d['progress']);$this->assertSame('pending_verification',$d['order']->status);$this->assertCount(4,$d['itemEvents']);$this->assertSame(2,DB::table('corrective_findings')->where('status','open')->count());
 }
 public function test_work_order_item_batch_rollback_and_authorization(): void {
 [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->loginInspector($m);$svc->start($id,1);$items=array_column($svc->detail($id)['items'],'id');$this->evidenceFor($id,[$items[0]],'before');$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,[$items[0]],'start','',true);
 $this->evidenceFor($id,[$items[0]],'after');try{$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,$items,'complete','Reviewed',true);$this->fail('Invalid transition');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}$this->assertSame(0,$svc->detail($id)['progress']);$this->assertCount(1,$svc->detail($id)['itemEvents']);
 try{$svc->updateItems($id,2,[$items[0]],'complete','Stale',true);$this->fail('Stale');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}$this->activate();$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$svc->updateItems($id,3,[$items[0]],'complete','Denied',true);
 }
 public function test_sla_policy_snapshot_and_extension(): void {
 [$ids,$m]=$this->approvedWorkOrderFixture();$sla=app(\App\Services\WorkOrderSla::class);$svc=app(\App\Services\GroupedWorkOrders::class);$sla->save(['critical'=>4,'high'=>12,'medium'=>72,'low'=>168],0);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$i=$svc->detail($id)['items'][0];$this->assertSame(12,(int)$i->sla_hours);$sla->save(['critical'=>4,'high'=>24,'medium'=>72,'low'=>168],1);$sla->extend($id,$i->id,1,5,'Parts delivery');$d=$svc->detail($id);$j=collect($d['items'])->firstWhere('id',$i->id);$this->assertSame($i->original_due_at,$j->original_due_at);$this->assertSame(\Illuminate\Support\Carbon::parse($i->due_at,'UTC')->addHours(5)->toDateTimeString(),$j->due_at);$this->assertCount(1,$d['extensions']);$this->loginInspector($m);$this->expectException(AuthorizationException::class);$sla->extend($id,$i->id,2,1,'Denied');
 }
 public function test_sla_late_completion_and_tenant_isolation(): void {
 [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->loginInspector($m);$svc->start($id,1);$items=array_column($svc->detail($id)['items'],'id');$this->evidenceFor($id,$items,'before');$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,$items,'start','',true);$this->travel(25)->hours();try{$this->assertSame('overdue',$svc->detail($id)['items'][0]->sla_state);$this->evidenceFor($id,$items,'after');$svc->updateItems($id,(int)$svc->detail($id)['order']->revision,$items,'complete','Repaired',true);$i=$svc->detail($id)['items'][0];$this->assertSame('completed_late',$i->sla_state);$this->assertNotNull($i->sla_breached_at);}finally{$this->travelBack();}$this->activate();$this->assertCount(0,$svc->listing());
 }
 private function evidenceFor(string $id,array $items,string $kind): void {
 $svc=app(\App\Services\GroupedWorkOrders::class);$im=imagecreatetruecolor(32,32);imagefill($im,0,0,imagecolorallocate($im,$kind==='before'?20:220,50,100));ob_start();imagepng($im);$data='data:image/png;base64,'.base64_encode(ob_get_clean());foreach($items as $item)app(\App\Services\WorkOrderEvidence::class)->store($id,$item,(int)$svc->detail($id)['order']->revision,$kind,$data);
 }
 public function test_remediation_evidence_required_and_private(): void {
 [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->loginInspector($m);$svc->start($id,1);$items=array_column($svc->detail($id)['items'],'id');
 try{$svc->updateItems($id,2,$items,'start','',true);$this->fail('Missing evidence');}catch(\Illuminate\Validation\ValidationException $e){$this->assertArrayHasKey('evidence',$e->errors());}
 $this->evidenceFor($id,$items,'before');$svc->updateItems($id,4,$items,'start','',true);$this->evidenceFor($id,$items,'after');$svc->updateItems($id,7,$items,'complete','Repaired',true);$ev=app(\App\Services\WorkOrderEvidence::class);$rows=$ev->listing($id);$this->assertCount(4,$rows);$this->assertStringStartsWith('data:image/jpeg;base64,',$ev->photo($id,$rows[0]->id));$this->activate();$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$ev->photo($id,$rows[0]->id);
 }
 public function test_remediation_evidence_duplicate_and_missing_after(): void {
 [$ids,$m]=$this->approvedWorkOrderFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->loginInspector($m);$svc->start($id,1);$items=array_column($svc->detail($id)['items'],'id');$this->evidenceFor($id,$items,'before');try{$this->evidenceFor($id,[$items[0]],'before');$this->fail('Duplicate');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(422,$e->getStatusCode());}$svc->updateItems($id,4,$items,'start','',true);$this->evidenceFor($id,[$items[0]],'after');try{$svc->updateItems($id,6,$items,'complete','Repaired',true);$this->fail('Missing after');}catch(\Illuminate\Validation\ValidationException $e){$this->assertArrayHasKey('evidence',$e->errors());}$this->assertSame(0,$svc->detail($id)['progress']);
 }

 private function reviewFixture(): array {
 [$ids,$m]=$this->approvedWorkOrderFixture();$reviewer=auth()->user();$svc=app(\App\Services\GroupedWorkOrders::class);$id=$svc->create($svc->preview($ids),['title'=>'Repair','description'=>'Reviewed','pic'=>$m->user_id,'confirmed'=>true]);$this->loginInspector($m);$svc->start($id,1);$items=array_column($svc->detail($id)['items'],'id');$this->evidenceFor($id,$items,'before');$svc->updateItems($id,4,$items,'start','',true);$this->evidenceFor($id,$items,'after');$svc->updateItems($id,7,$items,'complete','Repaired',true);$this->actingAs($reviewer);app(TenantContext::class)->activate($reviewer,$m->tenant_id);return [$id,$items,$m,$reviewer];
 }
 public function test_work_order_verification_and_closure(): void {
 [$id,$items]=$this->reviewFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$review=app(\App\Services\WorkOrderVerification::class);$review->review($id,8,[$items[0]],'verify','Criteria met',true);$this->assertSame('pending_verification',$svc->detail($id)['order']->status);$review->review($id,9,[$items[1]],'verify','Criteria met',true);$this->assertSame('completed',$svc->detail($id)['order']->status);$this->assertSame(2,DB::table('corrective_findings')->where('status','closed')->count());$this->assertCount(2,$review->history($id));
 }
 public function test_work_order_return_preserves_evidence_and_requires_new_attempt(): void {
 [$id,$items,$m]=$this->reviewFixture();$svc=app(\App\Services\GroupedWorkOrders::class);$review=app(\App\Services\WorkOrderVerification::class);$review->review($id,8,[$items[0]],'return','Rework required',true);$this->assertSame('in_progress',$svc->detail($id)['order']->status);$this->assertCount(4,app(\App\Services\WorkOrderEvidence::class)->listing($id));$this->loginInspector($m);try{$svc->updateItems($id,9,[$items[0]],'start','',true);$this->fail('Old evidence must not qualify');}catch(\Illuminate\Validation\ValidationException $e){$this->assertArrayHasKey('evidence',$e->errors());}$this->expectException(AuthorizationException::class);$review->review($id,9,[$items[1]],'verify','Denied',true);
 }
 public function test_finding_analytics_closure_and_history(): void {
 [$id,$items]=$this->reviewFixture();app(\App\Services\WorkOrderVerification::class)->review($id,8,[$items[0]],'verify','Criteria met',true);$svc=app(\App\Services\FindingAnalytics::class);$r=$svc->report(now('UTC')->subDay()->toDateString(),now('UTC')->addDay()->toDateString());$this->assertSame(2,$r['total']);$this->assertSame(1,$r['closed']);$this->assertEquals(50,$r['closure']);$this->assertCount(1,$svc->history(DB::table('work_order_items')->where('id',$items[0])->value('finding_id'))['work_order_reviews']);
 }
 public function test_finding_analytics_authorization_and_csv(): void {
 [$id,$items,$m]=$this->reviewFixture();$svc=app(\App\Services\FindingAnalytics::class);$this->assertSame("'=1+1",$svc::csvCell('=1+1'));$this->loginInspector($m);$this->expectException(AuthorizationException::class);$svc->report(now('UTC')->toDateString(),now('UTC')->toDateString());
 }
 public function test_assigned_finding_risk_and_plan_are_frozen(): void {
 [$id,$items]=$this->reviewFixture();$finding=DB::table('work_order_items')->where('id',$items[0])->value('finding_id');
 try {app(\App\Services\FindingRiskAssessment::class)->classify($finding,1,1,'Change',1);$this->fail('Assigned risk changed');} catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
 $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
 app(\App\Services\FindingActionPlanning::class)->save($finding,array_fill_keys(\App\Services\FindingActionPlanning::FIELDS,'Change'),1,1);
 }
 public function test_verification_corrupt_evidence_rolls_back(): void {
 [$id,$items]=$this->reviewFixture();DB::table('work_order_evidence')->where('item_id',$items[1])->where('kind','after')->update(['sha256'=>str_repeat('0',64)]);
 try {app(\App\Services\WorkOrderVerification::class)->review($id,8,$items,'verify','Checked',true);$this->fail('Corrupt evidence accepted');}catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(409,$e->getStatusCode());}
 $this->assertSame(0,DB::table('work_order_reviews')->where('work_order_id',$id)->count());$this->assertSame(2,DB::table('work_order_items')->where('work_order_id',$id)->where('status','remediated')->count());
 }
 public function test_csv_extended_formula_prefixes(): void {
 foreach(["\t=1",'  +1','＠SUM(A1)','＝1',"\u{FEFF}=1"] as $value)$this->assertSame("'".$value,\App\Services\FindingAnalytics::csvCell($value));
 $this->assertSame('APAR-001',\App\Services\FindingAnalytics::csvCell('APAR-001'));
 }
}
