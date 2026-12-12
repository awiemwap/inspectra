<?php
namespace App\Filament\Tenant\Resources\InspectionTaskResource\Pages;
use App\Filament\Tenant\Resources\InspectionTaskResource;
use App\Services\InspectionHistory;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
final class InspectionResultPage extends Page {
 protected static string $resource=InspectionTaskResource::class;
 public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable { return __('inspection-execution.inspection_history'); }
 protected string $view='inspectra.inspection-result';
 #[Locked] public string $taskId;
 public function mount(string $record): void {$this->taskId=$record;app(InspectionHistory::class)->detail($record);}
 protected function getViewData(): array {return app(InspectionHistory::class)->detail($this->taskId);}
}
