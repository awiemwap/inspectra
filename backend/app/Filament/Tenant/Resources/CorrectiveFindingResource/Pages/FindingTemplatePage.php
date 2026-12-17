<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use App\Services\{FindingActionTemplates,FindingActionPlanning};
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
final class FindingTemplatePage extends Page {
 protected static string $resource=CorrectiveFindingResource::class;
 protected string $view='inspectra.finding-templates';
 #[Locked] public ?string $templateId=null;
 #[Locked] public int $revision=0;
 public array $input=[];public string $search='';
 public function mount(): void {\App\Services\LegacyInspectionModules::guard();$this->resetForm();app(FindingActionTemplates::class)->listing();}
 public function resetForm(): void {$this->templateId=null;$this->revision=0;$this->input=['code'=>'','name'=>'','is_active'=>true]+array_fill_keys(FindingActionPlanning::FIELDS,'');}
 public function editTemplate(string $id): void {$r=app(FindingActionTemplates::class)->get($id,false);$this->templateId=$r->id;$this->revision=(int)$r->revision;$this->input=['code'=>$r->code,'name'=>$r->name,'is_active'=>(bool)$r->is_active]+json_decode($r->content,true,512,JSON_THROW_ON_ERROR);}
 public function saveTemplate(): void {$id=app(FindingActionTemplates::class)->save($this->templateId,$this->revision,$this->input);$this->editTemplate($id);\Filament\Notifications\Notification::make()->title(__('findings.template_saved'))->success()->send();}
 protected function getViewData(): array {return ['templates'=>app(FindingActionTemplates::class)->listing(false,$this->search)];}

 public function hydrate(): void {\App\Services\LegacyInspectionModules::guard();}
}
