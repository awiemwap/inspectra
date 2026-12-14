<?php
namespace App\Filament\Tenant\Pages;

use App\Services\OperationsMonitor;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class OperationsBoard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-signal';
    protected static string|\UnitEnum|null $navigationGroup='monitoring';
    protected static ?int $navigationSort=5;
    protected static ?string $slug='operations-board';
    protected string $view='inspectra.operations-board';
    #[Locked] public string $subject='';
    #[Locked] public ?string $patrol=null;
    public int $days=1;
    public string $inspectionCategory='';
    public bool $automatic=true;
    #[Locked] public bool $showPhotos=false;
    public static function canAccess(): bool{return app(OperationsMonitor::class)->canView();}
    public static function getNavigationLabel(): string{return __('operations.board');}
    public function getTitle(): string{return static::getNavigationLabel();}
    private function identity(): string{return auth()->id().':'.app(OperationsMonitor::class)->authorize();}
    public function mount(): void{$this->subject=$this->identity();}
    public function hydrate(): void{abort_unless($this->subject===$this->identity(),403);}
    public function updatedDays(): void{$this->hydrate();abort_unless(in_array($this->days,[1,7,30],true),422);$this->patrol=null;$this->showPhotos=false;}
    public function openPatrol(string $id): void{$this->hydrate();app(OperationsMonitor::class)->selectPatrol($id,$this->days);$this->patrol=$id;$this->showPhotos=false;}
    public function closePatrol(): void{$this->hydrate();$this->patrol=null;$this->showPhotos=false;}
    public function togglePhotos(): void{$this->hydrate();$this->showPhotos=!$this->showPhotos;if($this->showPhotos)$this->automatic=false;}
    public function updatedAutomatic(): void{$this->hydrate();if($this->automatic)$this->showPhotos=false;}
    protected function getViewData(): array{$this->hydrate();abort_unless(in_array($this->days,[1,7,30],true),422);$data=app(OperationsMonitor::class)->snapshot($this->days,$this->patrol,$this->inspectionCategory,$this->showPhotos&&!$this->automatic);
        $data['offlinePending']=null;
        if(app(\App\Services\Field\OfflineReports::class)->canReview())
            $data['offlinePending']=\Illuminate\Support\Facades\DB::table('offline_field_reports')->where('tenant_id',app(\App\Tenancy\TenantContext::class)->id())->where('status','pending_review')->count();
        return $data;}
}
