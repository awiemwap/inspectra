<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use App\Services\{BulkFindingPlanning,FindingActionPlanning};
use App\Tenancy\TenantPermissions;
use Filament\Resources\Pages\Page;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class BulkFindingPage extends Page
{
    protected static string $resource=CorrectiveFindingResource::class;
    protected string $view='inspectra.bulk-finding';
    #[Locked] public array $rows=[];
    public string $mode='risk';
    public $likelihood=1;
    public $impact=1;
    public string $notes='';
    public array $plan=[];
    public bool $confirmed=false;
    public function mount(): void
    {\App\Services\LegacyInspectionModules::guard();
        app(TenantPermissions::class)->authorize('inspections.verify');
        $ids=request()->query('ids','');
        abort_unless(is_string($ids)&&strlen($ids)<=2700,422);
        $this->rows=app(BulkFindingPlanning::class)->preview(explode(',',$ids));
        $this->plan=array_fill_keys(FindingActionPlanning::FIELDS,'');
    }
 public string $templateChoice='';
 public function loadTemplate(): void { $this->plan=app(\App\Services\FindingActionTemplates::class)->content($this->templateChoice); $this->confirmed=false; }
    public function applyBatch(): void
    {
        try {
            $count=app(BulkFindingPlanning::class)->apply($this->rows,$this->mode,array_intersect_key($this->plan,array_flip(FindingActionPlanning::FIELDS))+['likelihood'=>$this->likelihood,'impact'=>$this->impact,'notes'=>$this->notes,'confirmed'=>$this->confirmed]);
        } catch (ValidationException $e) {
            Notification::make()->title(__('findings.batch_rejected'))->body(collect($e->errors())->flatten()->first())->danger()->send(); return;
        } catch (HttpException|ModelNotFoundException $e) {
            Notification::make()->title(__('findings.batch_rejected'))->body(__('findings.no_changes_saved_check_permissions_and_reload_the_selection'))->danger()->send(); return;
        }
        Notification::make()->title(__('localization.saved_findings', ['count'=>$count]))->success()->send();
        $this->redirect(CorrectiveFindingResource::getUrl('index'));
    }
    protected function getViewData(): array
    {
        app(TenantPermissions::class)->authorize('inspections.verify');
        // Recheck visibility without replacing the locked expected revisions.
        app(BulkFindingPlanning::class)->preview(array_column($this->rows,'id'));
        return [];
    }

 public function hydrate(): void {\App\Services\LegacyInspectionModules::guard();}
}
