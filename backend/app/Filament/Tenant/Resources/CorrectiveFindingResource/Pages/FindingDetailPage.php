<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use App\Services\CorrectiveFindingRegistry;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
final class FindingDetailPage extends Page {
 protected static string $resource=CorrectiveFindingResource::class;
 protected string $view='inspectra.finding-detail';
 #[Locked] public string $findingId;
 #[Locked] public int $riskRevision=0;
 public $likelihood=1;
 public $impact=1;
 public $riskNotes='';
 public function classifyRisk(): void {
  app(\App\Services\FindingRiskAssessment::class)->classify($this->findingId,$this->likelihood,$this->impact,$this->riskNotes,$this->riskRevision);
  $this->riskRevision++;$this->riskNotes='';
  \Filament\Notifications\Notification::make()->title('Risk assessment saved')->success()->send();
 }
 public function mount(string $record): void{$this->findingId=$record;app(CorrectiveFindingRegistry::class)->detail($record);$h=app(\App\Services\FindingRiskAssessment::class)->history($record);$this->riskRevision=(int)($h[0]->revision??0);$this->likelihood=$h[0]->likelihood??1;$this->impact=$h[0]->impact??1;}
 protected function getViewData(): array{return app(CorrectiveFindingRegistry::class)->detail($this->findingId)+['riskHistory'=>app(\App\Services\FindingRiskAssessment::class)->history($this->findingId),'canClassify'=>app(\App\Tenancy\TenantPermissions::class)->allows('inspections.verify')];}
}
