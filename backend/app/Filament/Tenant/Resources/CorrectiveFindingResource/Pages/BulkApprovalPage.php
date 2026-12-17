<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use App\Services\BulkFindingApproval;
use Filament\Resources\Pages\Page;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;
final class BulkApprovalPage extends Page {
 protected static string $resource=CorrectiveFindingResource::class;
 protected string $view='inspectra.bulk-approval';
 #[Locked] public array $rows=[];
 public array $selected=[];
 public string $groupBy='reason';
 public bool $confirmed=false;
 public function mount(): void {\App\Services\LegacyInspectionModules::guard(); $ids=request()->query('ids','');abort_unless(is_string($ids)&&strlen($ids)<=2700,422);$this->rows=app(BulkFindingApproval::class)->preview(explode(',',$ids));$this->selected=array_column(array_filter($this->rows,fn($r)=>$r['eligibility']==='Eligible'),'id'); }
 public function updatedSelected(): void {$this->confirmed=false;}
 public function chooseGroup(string $key): void {$groups=app(BulkFindingApproval::class)->groups($this->rows,$this->groupBy);$this->selected=array_column(array_filter($this->rows,fn($r)=>in_array($r['id'],$groups[$key]??[],true)&&$r['eligibility']==='Eligible'),'id');$this->confirmed=false;}
 public function approveBatch(): void {
  try { $rows=array_values(array_filter($this->rows,fn($r)=>in_array($r['id'],$this->selected,true)));abort_unless(count($rows)===count($this->selected),422);$n=app(BulkFindingApproval::class)->approve($rows,$this->confirmed); }
  catch(\Illuminate\Validation\ValidationException|\Symfony\Component\HttpKernel\Exception\HttpException|\Illuminate\Database\Eloquent\ModelNotFoundException|\Illuminate\Auth\Access\AuthorizationException $e){Notification::make()->title(__('findings.batch_rejected'))->body(__('findings.no_changes_saved_check_eligibility_and_reload'))->danger()->send();return;}
  Notification::make()->title(__('localization.approved_plans', ['count'=>$n]))->success()->send();$this->redirect(CorrectiveFindingResource::getUrl('index'));
 }
 protected function getViewData(): array { $svc=app(BulkFindingApproval::class);$svc->preview(array_column($this->rows,'id'));return ['groups'=>$svc->groups($this->rows,$this->groupBy)]; }

 public function hydrate(): void {\App\Services\LegacyInspectionModules::guard();}
}
