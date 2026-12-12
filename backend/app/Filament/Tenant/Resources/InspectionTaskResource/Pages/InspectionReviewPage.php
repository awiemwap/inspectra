<?php
namespace App\Filament\Tenant\Resources\InspectionTaskResource\Pages;
use App\Filament\Tenant\Resources\InspectionTaskResource;
use App\Services\InspectionSubmission;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
final class InspectionReviewPage extends Page {
 protected static string $resource=InspectionTaskResource::class;
 public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable { return __('inspection-execution.inspection_review'); }
 protected string $view='inspectra.inspection-review';
 #[Locked] public string $taskId;
 #[Locked] public string $submissionId;
 public string $notes='';
 public function mount(string $record): void {$this->taskId=$record;$this->submissionId=app(InspectionSubmission::class)->reviewData($record)['submission']->id;}
 protected function getViewData(): array {$d=app(InspectionSubmission::class)->reviewData($this->taskId);abort_unless($d['submission']->id===$this->submissionId,409);return $d;}
 public function decide(string $decision): void {app(InspectionSubmission::class)->review($this->taskId,$this->submissionId,$decision,$this->notes);$this->redirect(InspectionTaskResource::getUrl('index'));}
}
