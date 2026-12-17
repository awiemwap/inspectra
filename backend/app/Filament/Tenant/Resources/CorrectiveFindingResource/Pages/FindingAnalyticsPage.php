<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use App\Services\FindingAnalytics;
use App\Tenancy\TenantPermissions;
use Filament\Resources\Pages\Page;
final class FindingAnalyticsPage extends Page {
 protected static string $resource=CorrectiveFindingResource::class;
 protected string $view='inspectra.finding-analytics';
 public string $from='';public string $to='';public string $area='';public string $findingId='';
 public function mount(): void {\App\Services\LegacyInspectionModules::guard();app(TenantPermissions::class)->authorize('inspections.verify');$this->from=now('UTC')->startOfMonth()->toDateString();$this->to=now('UTC')->toDateString();}
 public function applyFilters(): void {$this->findingId='';app(FindingAnalytics::class)->report($this->from,$this->to,$this->area);}
 public function export(){ app(\App\Services\Saas\CommercialGate::class)->authorize('reports.csv', 'export'); $r=app(FindingAnalytics::class)->report($this->from,$this->to,$this->area);return response()->streamDownload(function()use($r){$f=fopen('php://output','w');fputcsv($f,['Finding ID','Asset','Area','Question','Severity','Status','Opened UTC','WO','PIC ID','SLA','Attempt','Open age days'],',','"','');foreach($r['rows'] as $row)fputcsv($f,array_map([FindingAnalytics::class,'csvCell'],$row),',','"','');fclose($f);},'finding-analytics.csv',['Content-Type'=>'text/csv; charset=UTF-8']);}
 protected function getViewData(): array {$s=app(FindingAnalytics::class);return ['report'=>$s->report($this->from,$this->to,$this->area),'areas'=>$s->areas(),'history'=>$this->findingId!==''?$s->history($this->findingId):[]];}

 public function hydrate(): void {\App\Services\LegacyInspectionModules::guard();}
}
