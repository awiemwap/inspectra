<?php
namespace App\Filament\Tenant\Resources\InspectionTaskResource\Pages;
use App\Filament\Tenant\Resources\InspectionTaskResource;
use Filament\Resources\Pages\Page;
use Carbon\CarbonImmutable;
class InspectionCalendar extends Page {
 protected static string $resource=InspectionTaskResource::class;
 protected string $view='inspectra.inspection-calendar';
 public string $month='';
 public function mount(): void {$this->month=now('UTC')->format('Y-m');}
 public function getViewData(): array {
  abort_unless(preg_match('/\A20[0-9]{2}-(0[1-9]|1[0-2])\z/',$this->month),422);
  $start=CarbonImmutable::createFromFormat('!Y-m',$this->month,'UTC');
  $query=InspectionTaskResource::getEloquentQuery()->where('due_at','>=',$start)->where('due_at','<',$start->addMonth());
  return ['days'=>$query->selectRaw('DATE(due_at) as day, COUNT(*) as total')->groupByRaw('DATE(due_at)')->pluck('total','day')->all(),'start'=>$start];
 }
}
