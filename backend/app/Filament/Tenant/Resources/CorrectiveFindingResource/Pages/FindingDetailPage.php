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
 public function mount(string $record): void{$this->findingId=$record;app(CorrectiveFindingRegistry::class)->detail($record);}
 protected function getViewData(): array{return app(CorrectiveFindingRegistry::class)->detail($this->findingId);}
}
