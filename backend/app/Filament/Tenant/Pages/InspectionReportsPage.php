<?php
namespace App\Filament\Tenant\Pages;

use App\Models\Asset;
use App\Services\InspectionReports;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class InspectionReportsPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-document-chart-bar';
    protected static string|\UnitEnum|null $navigationGroup='inspections';
    protected static ?int $navigationSort=85;
    protected static ?string $slug='inspection-reports';
    protected string $view='inspectra.inspection-reports';
    #[Locked] public string $subject='';
    public string $category='';
    public int $pageNumber=1;
    public int $year;
    public string $assetCode='';
    public static function canAccess(): bool{return app(InspectionReports::class)->canView();}
    public static function getNavigationLabel(): string{return __('asset-report.title');}
    public function getTitle(): string{return static::getNavigationLabel();}
    public function mount(): void {
        $svc=app(InspectionReports::class);$this->subject=$svc->identity();$this->year=$svc->currentYear();
        $id=request()->query('asset');
        if(is_string($id)&&$id!==''){
            $a=Asset::query()->findOrFail($id);$this->assetCode=$a->code;
        }
    }
    public function hydrate(): void{abort_unless($this->subject===app(InspectionReports::class)->identity(),403);}
    public function updatedCategory(): void{$this->pageNumber=1;}
    public function previous(): void{$this->hydrate();$this->pageNumber=max(1,$this->pageNumber-1);}
    public function next(): void{$this->hydrate();$this->pageNumber=min(100000,$this->pageNumber+1);}
    protected function getViewData(): array {
        $this->hydrate();$s=app(InspectionReports::class);
        return $s->fitness($this->category,$this->pageNumber)+['categories'=>$s->categories(),'currentYear'=>$s->currentYear(),
            'canPrint'=>$s->canExport('print'),'canExcel'=>$s->canExport('xlsx'),'canPdf'=>$s->canExport('pdf')];
    }
}
