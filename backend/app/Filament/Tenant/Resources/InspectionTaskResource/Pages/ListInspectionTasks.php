<?php
namespace App\Filament\Tenant\Resources\InspectionTaskResource\Pages;
use App\Filament\Tenant\Resources\InspectionTaskResource;
use App\Models\{InspectionSchedule,InspectionAssignment,Asset,ScheduleAsset};
use App\Services\{ManualInspectionTasks,InspectionTaskGenerator,InspectionTaskAssignment};
use App\Tenancy\TenantPermissions;
use Filament\Actions\Action;
use Filament\Forms\Components\{Select,DatePicker};
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
class ListInspectionTasks extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=InspectionTaskResource::class;
 protected function getHeaderActions(): array {return [
 Action::make('calendar')->url(fn()=>InspectionTaskResource::getUrl('calendar')),
 Action::make('manualTask')->label('Create manual task')->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))->schema([
 Select::make('schedule_id')->label('Schedule (empty for ad-hoc)')->options(fn()=>InspectionSchedule::query()->where('is_active',true)->pluck('name','id')->all())->searchable()->live(),
 Select::make('assignment_id')->label('Inspection assignment')->visible(fn(Get $get)=>!$get('schedule_id'))->required(fn(Get $get)=>!$get('schedule_id'))->options(fn()=>InspectionAssignment::query()->where('is_active',true)->with(['assetType','version'])->get()->mapWithKeys(fn($a)=>[$a->id=>$a->assetType->name.' / '.$a->version->title.' v'.$a->version->version])->all())->searchable()->live(),
 Select::make('asset_id')->required()->searchable()->options(function(Get $get){$q=Asset::query()->where('is_active',true);if($get('schedule_id'))$q->whereIn('id',ScheduleAsset::query()->where('schedule_id',$get('schedule_id'))->select('asset_id'));elseif($get('assignment_id'))$q->where('asset_type_id',InspectionAssignment::query()->findOrFail($get('assignment_id'))->asset_type_id);else return [];return $q->get()->mapWithKeys(fn($a)=>[$a->id=>$a->code.' - '.$a->name])->all();}),
 DatePicker::make('due_date')->required(),Select::make('assigned_user_id')->label('Inspector')->options(fn()=>app(InspectionTaskAssignment::class)->options())->searchable(),...InspectionTaskResource::metadataFields()
 ])->action(function(array $data){app(ManualInspectionTasks::class)->create($data);Notification::make()->title('Task created')->success()->send();}),
 Action::make('generateNow')->label('Generate now')->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))->schema([Select::make('schedule_id')->required()->options(fn()=>InspectionSchedule::query()->where('is_active',true)->pluck('name','id')->all())->searchable()])->requiresConfirmation()->action(function(array $data){$r=app(InspectionTaskGenerator::class)->run($data['schedule_id'],new \DateTimeImmutable('now',new \DateTimeZone('UTC')));$n=Notification::make()->title($r['blocked']?'Generation blocked':'Generation finished')->body('Created: '.$r['created'].' | Existing: '.$r['existing'].' | Occurrences: '.$r['occurrences']);if($r['blocked'])$n->warning();else $n->success();$n->send();})];}
}
