<?php
namespace App\Filament\Tenant\Resources;
use App\Models\{InspectionSchedule,InspectionAssignment,Asset,ScheduleAsset};
use App\Tenancy\{TenantContext,TenantPermissions};
use Filament\Schemas\Schema;
use Filament\Forms\Components\{Select,TextInput,DatePicker,Toggle};
use Filament\Schemas\Components\Utilities\{Get,Set};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn,IconColumn};
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};
class InspectionScheduleResource extends InspectionBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?int $navigationSort = 20;
 public static function getModelLabel(): string { return __('inspection-management.inspection_schedule'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.inspection_schedules'); }

 protected static ?string $model=InspectionSchedule::class;
 public static function canCreate(): bool { return app(TenantPermissions::class)->allows('schedules.manage'); }
 public static function frequencies(): array { return array_combine($f=['daily','weekly','monthly','quarterly','semiannual','annual','custom'],array_map(fn($v)=>__('inspection-management.'.$v),$f)); }
 public static function form(Schema $schema): Schema { return $schema->components([
 Select::make('inspection_assignment_id')->prefixIcon('heroicon-o-user-group')->label(__('inspection-management.inspection_assignment'))->options(fn()=>InspectionAssignment::query()->where('is_active',true)->whereHas('assetType',fn($q)=>$q->where('is_active',true))->whereHas('version',fn($q)=>$q->where('status','published'))->with(['assetType','version'])->get()->mapWithKeys(fn($a)=>[$a->id=>$a->assetType->name.' — '.$a->version->title.' (v'.$a->version->version.')'])->all())->searchable()->required()->hiddenOn('edit')->dehydrated(fn($operation)=>$operation==='create')->live()->afterStateUpdated(fn(Set $set)=>$set('asset_ids',[])),
 TextInput::make('code')->prefixIcon('heroicon-o-hashtag')->label(__('inspection-management.code'))->required()->maxLength(50),TextInput::make('name')->prefixIcon('heroicon-o-identification')->label(__('inspection-management.name'))->required()->maxLength(150),
 Select::make('frequency')->prefixIcon('heroicon-o-arrow-path')->label(__('inspection-management.frequency'))->options(static::frequencies())->required()->default('monthly'),TextInput::make('interval')->prefixIcon('heroicon-o-clock')->label(__('inspection-management.interval'))->integer()->minValue(1)->maxValue(365)->required()->default(1),
 TextInput::make('timezone')->prefixIcon('heroicon-o-globe-alt')->label(__('inspection-management.timezone'))->required()->default(fn()=>\App\Models\Tenant::findOrFail(app(TenantContext::class)->id())->timezone),DatePicker::make('start_date')->label(__('inspection-management.start_date'))->required(),DatePicker::make('end_date')->label(__('inspection-management.end_date')),Toggle::make('is_active')->label(__('inspection-management.is_active'))->default(true),
 Select::make('default_inspector_id')->prefixIcon('heroicon-o-user-circle')->label(__('inspection-management.default_inspector'))->options(fn()=>app(\App\Services\InspectionTaskAssignment::class)->options())->searchable()->helperText(__('inspection-management.new_automatic_tasks_only_invalid_membership_leaves_tasks_unassigned')),
 Select::make('asset_ids')->prefixIcon('heroicon-o-cube')->label(__('inspection-management.initial_assets'))->multiple()->searchable()->options(function(Get $get){ $a=InspectionAssignment::query()->find($get('inspection_assignment_id')); return $a ? Asset::query()->where('asset_type_id',$a->asset_type_id)->where('is_active',true)->orderBy('code')->get()->mapWithKeys(fn($asset)=>[$asset->id=>$asset->code.' — '.$asset->name])->all():[]; })->hiddenOn('edit')->dehydrated(fn($operation)=>$operation==='create')->helperText(__('inspection-management.optional_manage_additional_assets_in_schedule_assets'))]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('code')->label(__('inspection-management.code'))->searchable(),TextColumn::make('name')->label(__('inspection-management.name'))->searchable(),TextColumn::make('frequency')->label(__('inspection-management.frequency'))->formatStateUsing(fn($state)=>\App\Support\Ui\InspectionManagementLabels::state($state)),TextColumn::make('defaultInspector.name')->label(__('inspection-management.name'))->placeholder(__('inspection-management.unassigned')),TextColumn::make('interval')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.interval')),TextColumn::make('start_date')->label(__('inspection-management.start_date'))->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::timestamp($state,false)),TextColumn::make('end_date')->label(__('inspection-management.end_date'))->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::timestamp($state,false)),IconColumn::make('is_active')->label(__('inspection-management.is_active'))->boolean()])->recordActions([EditAction::make()]); }
 public static function persist(array $data,?InspectionSchedule $record=null): InspectionSchedule {
 app(TenantPermissions::class)->authorize('schedules.manage'); $tenant=app(TenantContext::class)->id();
 return DB::transaction(function() use($data,$record,$tenant){
 if($record){ abort_unless(static::canEdit($record),403); $record=InspectionSchedule::query()->lockForUpdate()->findOrFail($record->id); }
 $unique=Rule::unique('inspection_schedules','code')->where('tenant_id',$tenant); if($record)$unique->ignore($record->id);
 $rules=['code'=>['required','string','max:50',$unique],'name'=>'required|string|max:150','frequency'=>['required',Rule::in(array_keys(static::frequencies()))],'interval'=>'required|integer|min:1|max:365','timezone'=>'required|timezone','start_date'=>'required|date_format:Y-m-d','end_date'=>'nullable|date_format:Y-m-d|after_or_equal:start_date','is_active'=>'required|boolean'];
 if(!$record){ $rules['inspection_assignment_id']=['required',Rule::exists('inspection_assignments','id')->where('tenant_id',$tenant)]; $rules['asset_ids']='sometimes|array|max:500'; $rules['asset_ids.*']=['required','distinct',Rule::exists('assets','id')->where('tenant_id',$tenant)]; }
 $rules['default_inspector_id']='sometimes|nullable|integer|min:1'; $valid=validator($data,$rules)->validate(); $hasDefault=array_key_exists('default_inspector_id',$valid); $default=$valid['default_inspector_id']??null; unset($valid['default_inspector_id']); $ids=$valid['asset_ids']??[]; unset($valid['asset_ids']);
 if(!$record){ $a=InspectionAssignment::query()->with(['assetType','version'])->findOrFail($valid['inspection_assignment_id']); if(!$a->is_active||!$a->assetType?->is_active||$a->version?->status!=='published')throw ValidationException::withMessages(['inspection_assignment_id'=>'Select an active published assignment.']); if($ids && (!$valid['is_active']||Asset::query()->whereIn('id',$ids)->where('asset_type_id',$a->asset_type_id)->where('is_active',true)->count()!==count($ids)))throw ValidationException::withMessages(['asset_ids'=>'Select active matching assets for an active schedule.']); }
 $record??=new InspectionSchedule(); $record->fill($valid); if($hasDefault) $record->default_inspector_id=$default; $record->saveOrFail(); foreach($ids as $id) ScheduleAsset::create(['schedule_id'=>$record->id,'asset_id'=>$id]); return $record;
 }); }
 public static function getPages(): array { return ['index'=>InspectionScheduleResource\Pages\ListInspectionSchedules::route('/'),'create'=>InspectionScheduleResource\Pages\CreateInspectionSchedule::route('/create'),'edit'=>InspectionScheduleResource\Pages\EditInspectionSchedule::route('/{record}/edit')]; }
}
