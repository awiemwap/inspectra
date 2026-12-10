<?php
namespace App\Services;
use App\Models\{InspectionTemplate,InspectionTemplateVersion,InspectionQuestion};
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class InspectionTemplateLifecycle {
 private function run(InspectionTemplateVersion $version, callable $action, string $permission): InspectionTemplateVersion {
  app(TenantPermissions::class)->authorize($permission);
  return DB::transaction(function() use($version,$action,$permission) {
   $v=InspectionTemplateVersion::query()->findOrFail($version->getKey());
   $t=InspectionTemplate::query()->lockForUpdate()->findOrFail($v->template_id);
   $v=InspectionTemplateVersion::query()->lockForUpdate()->findOrFail($v->id);
   app(TenantPermissions::class)->authorize($permission);
   return $action($v,$t);
  },3);
 }
 public function publish(InspectionTemplateVersion $version): InspectionTemplateVersion {
  return $this->run($version,function($v){
   abort_unless($v->status==='draft',403);
   $questions=$v->questions()->get();
   if($questions->isEmpty()) throw ValidationException::withMessages(['template'=>'Add at least one question before publishing.']);
   foreach($questions as $q) InspectionQuestionRules::config($q->type,$q->config??[]);
   $v->status='published'; $v->published_at=now(); $v->saveOrFail(); return $v;
  }, 'templates.publish');
 }
 public function archive(InspectionTemplateVersion $version): InspectionTemplateVersion {
  return $this->run($version,function($v){ abort_unless($v->status==='published',403); $v->status='archived'; $v->saveOrFail(); return $v; }, 'templates.publish');
 }
 public function cloneVersion(InspectionTemplateVersion $version): InspectionTemplateVersion {
  return $this->run($version,function($v,$t){
   $next=InspectionTemplateVersion::create(['template_id'=>$t->id,'version'=>((int)$t->versions()->max('version'))+1,'title'=>$v->title,'instructions'=>$v->instructions]);
   foreach($v->questions()->get() as $q) InspectionQuestion::create(array_merge($q->only(['key','label','type','position','is_required','config']),['version_id'=>$next->id]));
   return $next;
  }, 'templates.manage');
 }
}
