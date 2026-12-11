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
 public function mount(string $record): void { $this->executionId=$record; $this->checklist(); }
 public function checklist(): array {
  $e=InspectionExecution::query()->findOrFail($this->executionId);
  $snapshot=app(InspectionChecklist::class)->snapshot($e);
  $grant=session()->get('inspectra.checklist.'.$e->id);
  abort_unless(is_array($grant) && ($grant['tenant']??null)===$e->tenant_id && ($grant['user']??null)===(int)auth()->id() && ($grant['expires']??0)>=time(),403,'Resume inspection to verify location and QR again.');
  return $snapshot;
 }
 protected function getViewData(): array { return ['snapshot'=>$this->checklist()]; }
}
