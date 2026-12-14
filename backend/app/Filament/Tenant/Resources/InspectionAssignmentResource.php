<?php
namespace App\Filament\Tenant\Resources;
use App\Models\InspectionAssignment;
use App\Tenancy\{TenantContext,TenantPermissions};
use Filament\Schemas\Schema;
use Filament\Forms\Components\{Select,Toggle};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn,IconColumn};
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
class InspectionAssignmentResource extends InspectionBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?int $navigationSort = 30;
 public static function getModelLabel(): string { return __('inspection-management.inspection_assignment'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.inspection_assignments'); }

 protected static ?string $model=InspectionAssignment::class;
 public static function canCreate(): bool { return app(TenantPermissions::class)->allows('templates.assign'); }
 public static function form(Schema $schema): Schema { return $schema->components([
 Select::make('asset_type_id')->prefixIcon('heroicon-o-tag')->label(__('inspection-management.asset_type'))->relationship('assetType','name',fn(\Illuminate\Database\Eloquent\Builder $query)=>$query->where('is_active',true))->searchable()->preload()->required()->hiddenOn('edit')->dehydrated(fn($operation)=>$operation==='create'),
 Select::make('version_id')->prefixIcon('heroicon-o-document-duplicate')->label(__('inspection-management.version'))->relationship('version','title',fn(\Illuminate\Database\Eloquent\Builder $query)=>$query->where('status','published'))->getOptionLabelFromRecordUsing(fn(Model $record)=>$record->title.' (v'.$record->version.')')->searchable()->preload()->required()->hiddenOn('edit')->dehydrated(fn($operation)=>$operation==='create'),
 Toggle::make('is_active')->label(__('inspection-management.is_active'))->default(true)]); }
 public static function table(Table $table): Table { return $table->columns([TextColumn::make('assetType.name')->label(__('inspection-management.name'))->searchable(),TextColumn::make('version.title')->label(__('inspection-management.title')),TextColumn::make('version.version')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.version')),TextColumn::make('version.status')->label(__('inspection-management.status'))->formatStateUsing(fn($state)=>\App\Support\Ui\InspectionManagementLabels::state($state)),IconColumn::make('is_active')->label(__('inspection-management.is_active'))->boolean()])->recordActions([EditAction::make()]); }
 public static function validatedData(array $data,?Model $record=null): array {
 app(TenantPermissions::class)->authorize('templates.assign'); $tenant=app(TenantContext::class)->id();
 if($record) { abort_unless(static::canEdit($record),403); return validator($data,['is_active'=>'required|boolean'])->validate(); }
 return validator($data,['asset_type_id'=>['required',Rule::exists('asset_types','id')->where('tenant_id',$tenant)->where('is_active',true)],'version_id'=>['required',Rule::exists('inspection_template_versions','id')->where('tenant_id',$tenant)->where('status','published'),Rule::unique('inspection_assignments','version_id')->where('tenant_id',$tenant)->where('asset_type_id',$data['asset_type_id']??null)],'is_active'=>'required|boolean'])->validate();
 }
 public static function getPages(): array { return ['index'=>InspectionAssignmentResource\Pages\ListInspectionAssignments::route('/'),'create'=>InspectionAssignmentResource\Pages\CreateInspectionAssignment::route('/create'),'edit'=>InspectionAssignmentResource\Pages\EditInspectionAssignment::route('/{record}/edit')]; }
}
