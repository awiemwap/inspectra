<?php
namespace App\Filament\Tenant\Resources\InspectionTaskResource\Pages;
use App\Filament\Tenant\Resources\InspectionTaskResource;
use App\Models\InspectionExecution;
use App\Services\InspectionChecklist;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
final class InspectionChecklistPage extends Page {
 protected static string $resource=InspectionTaskResource::class;
 public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable { return __('inspection-execution.inspection_checklist'); }
 protected string $view='inspectra.inspection-checklist';
 #[Locked] public string $executionId;
 public array $answers=[];
 #[Locked] public array $summary=[];
 public function mount(string $record): void { $this->executionId=$record; $snapshot=$this->checklist(); $draft=app(\App\Services\InspectionDraft::class); $this->answers=$draft->load($record); foreach($snapshot['questions'] as $q) if($q['type']==='multiple_select' && !isset($this->answers[$q['id']])) $this->answers[$q['id']]=[]; $this->summary=$draft->evaluate($snapshot,$this->answers); unset($this->summary['values']); foreach($snapshot['questions'] as $q) if(in_array($q['type'],['photo','signature'],true)) unset($this->answers[$q['id']]); }
 public function saveEvidence(string $qid, ?string $data): void {
  $this->checklist(); app(\App\Services\InspectionEvidence::class)->store($this->executionId,$qid,$data);
  $draft=app(\App\Services\InspectionDraft::class);$saved=$draft->load($this->executionId);$this->summary=$draft->evaluate($this->checklist(),$saved);
  unset($this->summary['values']);
  \Filament\Notifications\Notification::make()->title(__('inspection-execution.evidence_saved'))->success()->send();
 }
 public function saveDraft(): void { $this->checklist(); $this->summary=app(\App\Services\InspectionDraft::class)->save($this->executionId,$this->answers); unset($this->summary['values']); \Filament\Notifications\Notification::make()->title(__('inspection-execution.draft_saved'))->success()->send(); }
 public function submitInspection(string $sample,string $qr): void {
  $this->checklist();$data=json_decode($sample,true);
  try {app(\App\Services\InspectionSubmission::class)->submit($this->executionId,is_array($data)?$data:[],$qr);}
  catch(\Illuminate\Validation\ValidationException $e){\Filament\Notifications\Notification::make()->title(__('inspection-execution.submission_rejected'))->body(\App\Support\Ui\InspectionExecutionLabels::message($e->getMessage()))->danger()->send();return;}
  \Filament\Notifications\Notification::make()->title(__('inspection-execution.inspection_submitted'))->success()->send();$this->redirect(InspectionTaskResource::getUrl('index'));
 }
 public function checklist(): array {
  $e=InspectionExecution::query()->findOrFail($this->executionId);
  $snapshot=app(InspectionChecklist::class)->snapshot($e);
  $grant=session()->get('inspectra.checklist.'.$e->id);
  abort_unless(is_array($grant) && ($grant['tenant']??null)===$e->tenant_id && ($grant['user']??null)===(int)auth()->id() && ($grant['expires']??0)>=time(),403,__('inspection-execution.resume_inspection_to_verify_location_and_qr_again'));
  return $snapshot;
 }
 protected function getViewData(): array { return ['snapshot'=>$this->checklist(),'evidence'=>app(\App\Services\InspectionDraft::class)->load($this->executionId)]; }
}
