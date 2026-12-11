<?php
namespace App\Filament\Tenant\Resources\InspectionTaskResource\Pages;
use App\Filament\Tenant\Resources\InspectionTaskResource;
use App\Models\InspectionExecution;
use App\Services\InspectionChecklist;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
final class InspectionChecklistPage extends Page {
 protected static string $resource=InspectionTaskResource::class;
 protected string $view='inspectra.inspection-checklist';
 #[Locked] public string $executionId;
 public array $answers=[];
 #[Locked] public array $summary=[];
 public function mount(string $record): void { $this->executionId=$record; $snapshot=$this->checklist(); $draft=app(\App\Services\InspectionDraft::class); $this->answers=$draft->load($record); foreach($snapshot['questions'] as $q) if($q['type']==='multiple_select' && !isset($this->answers[$q['id']])) $this->answers[$q['id']]=[]; $this->summary=$draft->evaluate($snapshot,$this->answers); }
 public function saveDraft(): void { $this->checklist(); $this->summary=app(\App\Services\InspectionDraft::class)->save($this->executionId,$this->answers); \Filament\Notifications\Notification::make()->title('Draft saved')->success()->send(); }
 public function checklist(): array {
  $e=InspectionExecution::query()->findOrFail($this->executionId);
  $snapshot=app(InspectionChecklist::class)->snapshot($e);
  $grant=session()->get('inspectra.checklist.'.$e->id);
  abort_unless(is_array($grant) && ($grant['tenant']??null)===$e->tenant_id && ($grant['user']??null)===(int)auth()->id() && ($grant['expires']??0)>=time(),403,'Resume inspection to verify location and QR again.');
  return $snapshot;
 }
 protected function getViewData(): array { return ['snapshot'=>$this->checklist()]; }
}
