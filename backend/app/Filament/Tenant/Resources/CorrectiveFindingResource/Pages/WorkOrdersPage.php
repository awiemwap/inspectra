<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use App\Services\GroupedWorkOrders;
use App\Tenancy\TenantPermissions;
use Filament\Resources\Pages\Page;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;
final class WorkOrdersPage extends Page {
 protected static string $resource=CorrectiveFindingResource::class;
 protected string $view='inspectra.work-orders';
 #[Locked] public array $rows=[];
 #[Locked] public string $orderId='';
 #[Locked] public int $revision=0;
 public string $workOrderTitle='', $description='', $notes='';
 public string $pic=''; public bool $confirmed=false,$mine=false;
 public array $selectedItems=[];
 public string $itemNotes=''; public bool $itemConfirmed=false;
 #[Locked] public string $evidencePreview='';
 public array $reviewItems=[];
 public string $reviewNotes=''; public bool $reviewConfirmed=false;
 public function reviewItemsAction(string $decision): void {app(\App\Services\WorkOrderVerification::class)->review($this->orderId,$this->revision,$this->reviewItems,$decision,$this->reviewNotes,$this->reviewConfirmed);$this->openOrder($this->orderId);Notification::make()->title(__('work-orders.review_recorded'))->success()->send();}
 public function uploadEvidence(string $item,string $kind,string $data): void {app(\App\Services\WorkOrderEvidence::class)->store($this->orderId,$item,$this->revision,$kind,$data);$this->openOrder($this->orderId);Notification::make()->title(__('work-orders.evidence_saved'))->success()->send();}
 public function viewEvidence(string $id): void {$this->evidencePreview=app(\App\Services\WorkOrderEvidence::class)->photo($this->orderId,$id);}
 public function updateItems(string $action): void {app(GroupedWorkOrders::class)->updateItems($this->orderId,$this->revision,$this->selectedItems,$action,$this->itemNotes,$this->itemConfirmed);$this->openOrder($this->orderId);Notification::make()->title(__('work-orders.items_updated'))->success()->send();}
 #[Locked] public int $policyRevision=0;
 public array $slaPolicy=[]; public string $extensionItem="",$extensionHours="",$extensionReason="";
 public function saveSla(): void {app(\App\Services\WorkOrderSla::class)->save($this->slaPolicy,$this->policyRevision);$this->loadSla();Notification::make()->title(__('work-orders.sla_policy_saved'))->success()->send();}
 private function loadSla(): void {$p=app(\App\Services\WorkOrderSla::class)->policy();$this->policyRevision=$p["revision"];unset($p["revision"]);$this->slaPolicy=$p;}
 public function extendSla(): void {app(\App\Services\WorkOrderSla::class)->extend($this->orderId,$this->extensionItem,$this->revision,$this->extensionHours,$this->extensionReason);$this->openOrder($this->orderId);$this->extensionItem=$this->extensionHours=$this->extensionReason="";}
 public function mount(): void {\App\Services\LegacyInspectionModules::guard();app(TenantPermissions::class)->authorize('inspections.perform');if(app(TenantPermissions::class)->allows('inspections.verify'))$this->loadSla();$ids=request()->query('ids','');abort_unless(is_string($ids)&&strlen($ids)<=2700,422);if($ids!=='')$this->rows=app(GroupedWorkOrders::class)->preview(explode(',',$ids));}
 public function openOrder(string $id): void {$d=app(GroupedWorkOrders::class)->detail($id);$this->reviewItems=[];$this->reviewNotes='';$this->reviewConfirmed=false;$this->evidencePreview='';$this->orderId=$id;$this->revision=(int)$d['order']->revision;$this->pic='';$this->notes='';$this->selectedItems=[];$this->itemNotes='';$this->itemConfirmed=false;}
 public function createOrder(): void {$id=app(GroupedWorkOrders::class)->create($this->rows,['title'=>$this->workOrderTitle,'description'=>$this->description,'pic'=>$this->pic,'confirmed'=>$this->confirmed]);$this->rows=[];$this->confirmed=false;$this->openOrder($id);Notification::make()->title(__('work-orders.work_order_created'))->success()->send();}
 public function reassignOrder(): void {abort_unless(ctype_digit($this->pic),422);app(GroupedWorkOrders::class)->reassign($this->orderId,$this->revision,(int)$this->pic,$this->notes);$this->openOrder($this->orderId);}
 public function startOrder(): void {app(GroupedWorkOrders::class)->start($this->orderId,$this->revision);$this->openOrder($this->orderId);}
 protected function getViewData(): array {$svc=app(GroupedWorkOrders::class);$manage=app(TenantPermissions::class)->allows('inspections.verify');if($this->rows)$svc->preview(array_column($this->rows,'id'));return ['orders'=>$svc->listing($this->mine),'detail'=>$this->orderId!==''?$svc->detail($this->orderId):null,'candidates'=>$manage?$svc->candidates():[],'manage'=>$manage,'reviews'=>$this->orderId!==''?app(\App\Services\WorkOrderVerification::class)->history($this->orderId):[],'evidence'=>$this->orderId!==''?app(\App\Services\WorkOrderEvidence::class)->listing($this->orderId):[]];}

 public function hydrate(): void {\App\Services\LegacyInspectionModules::guard();}
}
