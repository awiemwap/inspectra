<?php
namespace App\Filament\Tenant\Pages;

use App\Services\AssetRecap;
use App\Services\Saas\CommercialGate;
use App\Tenancy\TenantPermissions;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AssetRecapPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-table-cells';
    protected static string|\UnitEnum|null $navigationGroup='assets';
    protected static ?int $navigationSort=11;
    protected static ?string $slug='asset-recap';
    protected string $view='inspectra.asset-recap';
    #[Locked] public string $subject='';
    public string $category='';
    public int $days=30;
    public static function canAccess(): bool{return app(AssetRecap::class)->canView();}
    public static function getNavigationLabel(): string{return __('operations.recap');}
    public function getTitle(): string{return static::getNavigationLabel();}
    private function identity(): string{return auth()->id().':'.app(AssetRecap::class)->authorize();}
    public function mount(): void{$this->subject=$this->identity();}
    public function hydrate(): void{abort_unless($this->subject===$this->identity(),403);}
    public function download(string $mode): StreamedResponse {$this->hydrate();return app(AssetRecap::class)->export($this->category,$this->days,$mode);}
    protected function getViewData(): array {
        $this->hydrate();$svc=app(AssetRecap::class);$gate=app(CommercialGate::class);
        $data=$svc->preview($this->category,$this->days);
        return $data+['categories'=>$svc->categories(),'canExport'=>app(TenantPermissions::class)->allows('reports.view')&&$gate->allows('reports.csv','export')&&$gate->allows('assets.core','export'),
            'canInspectionExport'=>$data['inspection']&&$gate->allows('inspections.execute','export')];
    }
}
