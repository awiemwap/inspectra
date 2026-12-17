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
 #[Locked] public int $planRevision=0;
 public array $planInput=[];
 public string $templateChoice='';
 public function loadTemplate(): void { $this->planInput=app(\App\Services\FindingActionTemplates::class)->content($this->templateChoice); }
 public function savePlan(): void {
  app(\App\Services\FindingActionPlanning::class)->save($this->findingId,$this->planInput,$this->planRevision,$this->riskRevision);
  $this->planRevision++;
  \Filament\Notifications\Notification::make()->title(__('findings.action_plan_saved'))->success()->send();
 }
 public function approvePlan(): void {
  app(\App\Services\FindingActionPlanning::class)->approve($this->findingId,$this->planRevision,$this->riskRevision);
  \Filament\Notifications\Notification::make()->title(__('findings.action_plan_approved'))->success()->send();
 }
 public $likelihood=1;
 public $impact=1;
 public $riskNotes='';
 public function classifyRisk(): void {
  app(\App\Services\FindingRiskAssessment::class)->classify($this->findingId,$this->likelihood,$this->impact,$this->riskNotes,$this->riskRevision);
  $this->riskRevision++;$this->riskNotes='';
  \Filament\Notifications\Notification::make()->title(__('findings.risk_assessment_saved'))->success()->send();
 }
 public function mount(string $record): void{\App\Services\LegacyInspectionModules::guard();$this->findingId=$record;app(CorrectiveFindingRegistry::class)->detail($record);$h=app(\App\Services\FindingRiskAssessment::class)->history($record);$this->riskRevision=(int)($h[0]->revision??0);$this->likelihood=$h[0]->likelihood??1;$this->impact=$h[0]->impact??1;$plans=app(\App\Services\FindingActionPlanning::class)->history($record);$this->planRevision=(int)($plans[0]->revision??0);foreach(\App\Services\FindingActionPlanning::FIELDS as $field)$this->planInput[$field]=$plans[0]->$field??'';}
 protected function getViewData(): array{return app(CorrectiveFindingRegistry::class)->detail($this->findingId)+['planHistory'=>app(\App\Services\FindingActionPlanning::class)->history($this->findingId),'riskHistory'=>app(\App\Services\FindingRiskAssessment::class)->history($this->findingId),'canClassify'=>app(\App\Tenancy\TenantPermissions::class)->allows('inspections.verify')];}

 public function hydrate(): void {\App\Services\LegacyInspectionModules::guard();}
}
