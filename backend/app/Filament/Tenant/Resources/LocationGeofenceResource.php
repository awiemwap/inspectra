<?php
namespace App\Filament\Tenant\Resources;
use App\Models\{LocationGeofence,Site,Building,Area,Asset};
use App\Tenancy\{TenantContext,TenantPermissions};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{Select,TextInput,Toggle,ViewField};
use Filament\Schemas\Components\Utilities\{Get,Set};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn,IconColumn};
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class LocationGeofenceResource extends Resource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?int $navigationSort = 50;
 public static function getModelLabel(): string { return __('inspection-management.geofence'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.geofences'); }

 protected static ?string $model=LocationGeofence::class;
 protected static bool $isScopedToTenant=false;
 public static function getNavigationGroup(): string|\UnitEnum|null { return 'locations'; }
 public static function getNavigationLabel(): string { return __('inspection-management.geofence_management'); }
 public const TARGETS=['site_id'=>Site::class,'building_id'=>Building::class,'area_id'=>Area::class,'asset_id'=>Asset::class];
 public static function canAccess(): bool {return static::canViewAny();}
 public static function canViewAny(): bool {return app(TenantPermissions::class)->allows('assets.manage') && app(\App\Services\Saas\CommercialGate::class)->allows('inspections.geofence', 'write');}
 public static function canCreate(): bool {return static::canViewAny();}
 public static function canEdit(Model $record): bool {return static::canCreate() && $record->tenant_id===app(TenantContext::class)->id();}
 public static function canView(Model $record): bool {return static::canEdit($record);}
 public static function canDelete(Model $record): bool {return false;}
 public static function canDeleteAny(): bool {return false;}
 public static function form(Schema $schema): Schema {
  $fields=[Select::make('level')->prefixIcon('heroicon-o-map')->label(__('inspection-management.level'))->options(['site_id'=>__('inspection-management.site'),'building_id'=>__('inspection-management.building'),'area_id'=>__('inspection-management.area'),'asset_id'=>__('inspection-management.asset')])->required()->live()->disabledOn('edit')->dehydrated(fn(?Model $record)=>!$record)->afterStateUpdated(function(Set $set){foreach(array_keys(self::TARGETS) as $key)$set($key,null);})];
  foreach(self::TARGETS as $key=>$model) $fields[]=Select::make($key)->prefixIcon('heroicon-o-map-pin')->label(__('inspection-management.'.str_replace('_id','',$key)))->options(fn()=> $model::query()->orderBy('name')->get(['id','code','name'])->mapWithKeys(fn($r)=>[$r->id=>$r->code.' — '.$r->name])->all())->searchable()->visible(fn(Get $get)=>$get('level')===$key)->required(fn(Get $get)=>$get('level')===$key)->disabledOn('edit')->dehydrated(fn(?Model $record)=>!$record);
  return $schema->components([...$fields,TextInput::make('latitude')->prefixIcon('heroicon-o-map-pin')->label(__('inspection-management.latitude'))->numeric()->minValue(-90)->maxValue(90)->required()->live(onBlur:true),TextInput::make('longitude')->prefixIcon('heroicon-o-map-pin')->label(__('inspection-management.longitude'))->numeric()->minValue(-180)->maxValue(180)->required()->live(onBlur:true),TextInput::make('radius_meters')->prefixIcon('heroicon-o-arrows-pointing-out')->label(__('inspection-management.radius_meters'))->integer()->minValue(1)->maxValue(10000)->default(50)->required()->live(onBlur:true),TextInput::make('max_accuracy_meters')->prefixIcon('heroicon-o-map-pin')->label(__('inspection-management.max_accuracy_meters'))->integer()->minValue(1)->maxValue(1000)->default(30)->required(),ViewField::make('map_picker')->view('inspectra.geofence-picker')->dehydrated(false)->columnSpanFull(),Toggle::make('is_active')->label(__('inspection-management.is_active'))->default(true)]);
 }
 public static function targetLabel(Model $record): string {foreach(self::TARGETS as $key=>$model) if($record->$key) { $target=$model::find($record->$key); return __('inspection-management.'.str_replace('_id','',$key)).': '.($target?->code??''). ' '.($target?->name??''); } return __('inspection-management.unknown');}
 public static function table(Table $table): Table {return $table->columns([TextColumn::make('target')->label(__('inspection-management.target'))->state(fn(Model $record)=>self::targetLabel($record)),TextColumn::make('latitude')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,6))->label(__('inspection-management.latitude')),TextColumn::make('longitude')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,6))->label(__('inspection-management.longitude')),TextColumn::make('radius_meters')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.radius_meters'))->suffix(' m'),TextColumn::make('max_accuracy_meters')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.max_accuracy_meters'))->suffix(' m'),IconColumn::make('is_active')->label(__('inspection-management.is_active'))->boolean()])->filters([\Filament\Tables\Filters\TernaryFilter::make('is_active')->label(__('inspection-management.is_active'))])->recordActions([EditAction::make()]);}
 public static function persist(array $data,?Model $record=null): LocationGeofence {
  app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.geofence', 'write'); $tenant=app(TenantContext::class)->id();
  return DB::transaction(function()use($data,$record,$tenant){
   if($record){abort_unless(self::canEdit($record),403);$record=LocationGeofence::query()->lockForUpdate()->findOrFail($record->getKey());}
   $values=validator($data,['latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180','radius_meters'=>'required|integer|between:1,10000','max_accuracy_meters'=>'required|integer|between:1,1000','is_active'=>'required|boolean'])->validate();
   if(!$record){$level=validator($data,['level'=>['required',Rule::in(array_keys(self::TARGETS))]])->validate()['level'];$model=self::TARGETS[$level];$id=validator($data,[$level=>['required','string',Rule::exists((new $model)->getTable(),'id')->where('tenant_id',$tenant),Rule::unique('location_geofences',$level)->where('tenant_id',$tenant)]])->validate()[$level];$values[$level]=$id;$record=new LocationGeofence;}
   $record->fill($values)->saveOrFail();return $record;
  },3);
 }
 public static function getPages(): array {return ['index'=>LocationGeofenceResource\Pages\ListLocationGeofences::route('/'),'create'=>LocationGeofenceResource\Pages\CreateLocationGeofence::route('/create'),'edit'=>LocationGeofenceResource\Pages\EditLocationGeofence::route('/{record}/edit')];}
}
