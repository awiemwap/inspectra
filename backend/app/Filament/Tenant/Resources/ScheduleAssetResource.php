<?php
namespace App\Filament\Tenant\Resources;
use App\Models\{ScheduleAsset,InspectionSchedule,Asset};
use App\Tenancy\{TenantContext,TenantPermissions};
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\{Get,Set};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\{Rule,ValidationException};
class ScheduleAssetResource extends InspectionBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';
    protected static ?int $navigationSort = 40;
 public static function getModelLabel(): string { return __('inspection-management.schedule_asset'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.schedule_assets'); }

 protected static ?string $model=ScheduleAsset::class;
 public static function canCreate(): bool { return app(TenantPermissions::class)->allows('schedules.manage'); }
 public static function canEdit(Model $record): bool { return false; }
 public static function form(Schema $schema): Schema { return $schema->components([
 Select::make('schedule_id')->prefixIcon('heroicon-o-calendar-days')->label(__('inspection-management.schedule'))->options(fn()=>InspectionSchedule::query()->where('is_active',true)->pluck('name','id')->all())->searchable()->required()->live()->afterStateUpdated(fn(Set $set)=>$set('asset_id',null)),
 Select::make('asset_id')->prefixIcon('heroicon-o-cube')->label(__('inspection-management.asset'))->options(function(Get $get){ $s=InspectionSchedule::query()->with('assignment')->find($get('schedule_id')); return $s?Asset::query()->where('asset_type_id',$s->assignment->asset_type_id)->where('is_active',true)->get()->mapWithKeys(fn($a)=>[$a->id=>$a->code.' — '.$a->name])->all():[]; })->searchable()->required()]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('schedule.name')->label(__('inspection-management.name'))->searchable(),TextColumn::make('asset.code')->label(__('inspection-management.code'))->searchable(),TextColumn::make('asset.name')->label(__('inspection-management.name'))]); }
 public static function add(array $data): ScheduleAsset { app(TenantPermissions::class)->authorize('schedules.manage'); $tenant=app(TenantContext::class)->id(); $v=validator($data,['schedule_id'=>['required',Rule::exists('inspection_schedules','id')->where('tenant_id',$tenant)],'asset_id'=>['required',Rule::exists('assets','id')->where('tenant_id',$tenant),Rule::unique('schedule_assets','asset_id')->where('tenant_id',$tenant)->where('schedule_id',$data['schedule_id']??null)]])->validate(); $s=InspectionSchedule::query()->with('assignment.version')->findOrFail($v['schedule_id']); $a=Asset::query()->findOrFail($v['asset_id']); if(!$s->is_active||!$a->is_active||!$s->assignment?->is_active||$s->assignment?->version?->status!=='published'||$a->asset_type_id!==$s->assignment?->asset_type_id)throw ValidationException::withMessages(['asset_id'=>'Invalid schedule or asset.']); return ScheduleAsset::create($v); }
 public static function getPages(): array { return ['index'=>ScheduleAssetResource\Pages\ListScheduleAssets::route('/'),'create'=>ScheduleAssetResource\Pages\CreateScheduleAsset::route('/create')]; }
}
