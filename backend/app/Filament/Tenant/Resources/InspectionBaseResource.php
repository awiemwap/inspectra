<?php
namespace App\Filament\Tenant\Resources;
use App\Models\{InspectionTemplate,InspectionTemplateVersion,InspectionQuestion};
use App\Tenancy\{TenantContext,TenantPermissions};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Filament\Schemas\Components\Utilities\Get;
abstract class InspectionBaseResource extends Resource {
 protected static bool $isScopedToTenant=false;
 public static function getNavigationGroup(): string|\UnitEnum|null { return 'inspections'; }
 public static function canViewAny(): bool { return app(TenantPermissions::class)->allows('templates.view'); }
 public static function canAccess(): bool { return static::canViewAny(); }
 public static function canCreate(): bool { return app(TenantPermissions::class)->allows('templates.manage'); }
 public static function canView(Model $record): bool { return static::canViewAny() && $record->tenant_id===app(TenantContext::class)->id(); }
 public static function canEdit(Model $record): bool { return static::canCreate() && static::canView($record) && match(true) { $record instanceof InspectionTemplateVersion => $record->status==='draft', $record instanceof InspectionQuestion => $record->version?->status==='draft', default=>true }; }
 public static function canDelete(Model $record): bool { return false; }
 public static function canDeleteAny(): bool { return false; }
 public static function types(): array { return ['pass_fail_na'=>__('inspection-management.pass_fail_n_a'),'boolean'=>__('inspection-management.yes_no'),'number'=>__('inspection-management.number'),'text'=>__('inspection-management.text'),'textarea'=>__('inspection-management.textarea'),'date'=>__('inspection-management.date'),'single_select'=>__('inspection-management.single_select'),'multiple_select'=>__('inspection-management.multiple_select'),'photo'=>__('inspection-management.photo'),'signature'=>__('inspection-management.signature'),'severity'=>__('inspection-management.severity')]; }
 public static function form(Schema $schema): Schema {
 $model=static::getModel();
 $fields=match($model) {
 InspectionTemplate::class=>[TextInput::make('code')->prefixIcon('heroicon-o-hashtag')->label(__('inspection-management.code'))->required()->maxLength(50),TextInput::make('name')->prefixIcon('heroicon-o-identification')->label(__('inspection-management.name'))->required()->maxLength(150),Textarea::make('description')->label(__('inspection-management.description'))->maxLength(5000)],
 InspectionTemplateVersion::class=>[Select::make('template_id')->prefixIcon('heroicon-o-document-text')->label(__('inspection-management.template'))->relationship('template','name')->searchable()->preload()->required()->disabledOn('edit')->dehydrated(),TextInput::make('version')->prefixIcon('heroicon-o-hashtag')->label(__('inspection-management.version'))->integer()->minValue(1)->required()->disabledOn('edit')->dehydrated(),TextInput::make('title')->prefixIcon('heroicon-o-document-text')->label(__('inspection-management.title'))->required()->maxLength(150),Textarea::make('instructions')->label(__('inspection-management.instructions'))->maxLength(5000)],
 default=>[Select::make('version_id')->prefixIcon('heroicon-o-document-duplicate')->label(__('inspection-management.version'))->relationship('version','title',fn ($query)=>$query->where('status','draft'))->getOptionLabelFromRecordUsing(fn (Model $record)=>$record->title.' (v'.$record->version.')')->searchable()->preload()->required()->disabledOn('edit')->dehydrated(),TextInput::make('key')->prefixIcon('heroicon-o-key')->label(__('inspection-management.key'))->required()->maxLength(50)->regex('/^[a-z][a-z0-9_]*$/')->helperText(__('inspection-management.lowercase_letters_numbers_and_underscores_start_with_a_letter')),TextInput::make('label')->prefixIcon('heroicon-o-tag')->label(__('inspection-management.label'))->required()->maxLength(255),Select::make('type')->prefixIcon('heroicon-o-tag')->label(__('inspection-management.type'))->options(static::types())->required()->live()->afterStateUpdated(fn (\Filament\Schemas\Components\Utilities\Set $set)=>$set('config', [])),TextInput::make('position')->prefixIcon('heroicon-o-list-bullet')->label(__('inspection-management.position'))->integer()->minValue(1)->required(),Toggle::make('is_required')->label(__('inspection-management.is_required'))->default(true)]};
 if ($model===InspectionQuestion::class) {
 $fields[] = Toggle::make('config.allow_na')->label(__('inspection-management.allow_na'))->default(true)->visible(fn(Get $get)=>$get('type')==='pass_fail_na');
 $fields[] = Select::make('config.expected')->prefixIcon('heroicon-o-check-circle')->label(__('inspection-management.expected'))->options(['yes'=>__('inspection-management.yes'),'no'=>__('inspection-management.no')])->visible(fn(Get $get)=>$get('type')==='boolean');
 foreach (['unit','min','max'] as $key) $fields[]=TextInput::make('config.'.$key)->maxLength(30)->visible(fn(Get $get)=>$get('type')==='number');
 $fields[]=TextInput::make('config.max_length')->prefixIcon('heroicon-o-hashtag')->label(__('inspection-management.max_length'))->integer()->minValue(1)->maxValue(5000)->visible(fn(Get $get)=>in_array($get('type'),['text','textarea'],true));
 foreach (['min_date','max_date'] as $key) $fields[]=\Filament\Forms\Components\DatePicker::make('config.'.$key)->visible(fn(Get $get)=>$get('type')==='date');
 $fields[]=Textarea::make('config.options')->label(__('inspection-management.options'))->helperText(__('inspection-management.one_option_per_line'))->visible(fn(Get $get)=>in_array($get('type'),['single_select','multiple_select'],true))->required(fn(Get $get)=>in_array($get('type'),['single_select','multiple_select'],true));
 }
 return $schema->components($fields);
 }
 public static function table(Table $table): Table {
 $columns=match(static::getModel()) { InspectionTemplate::class=>[TextColumn::make('code')->label(__('inspection-management.code'))->searchable(),TextColumn::make('name')->label(__('inspection-management.name'))->searchable()],InspectionTemplateVersion::class=>[TextColumn::make('template.name')->label(__('inspection-management.name')),TextColumn::make('version')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.version'))->sortable(),TextColumn::make('title')->label(__('inspection-management.title'))->searchable(),TextColumn::make('status')->label(__('inspection-management.status'))->formatStateUsing(fn($state)=>\App\Support\Ui\InspectionManagementLabels::state($state))],default=>[TextColumn::make('version.title')->label(__('inspection-management.title')),TextColumn::make('version.version')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.version')),TextColumn::make('position')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::numeric($state,0))->label(__('inspection-management.position'))->sortable(),TextColumn::make('key')->label(__('inspection-management.key')),TextColumn::make('label')->label(__('inspection-management.label'))->searchable(),TextColumn::make('type')->label(__('inspection-management.type'))->formatStateUsing(fn($state)=>\App\Support\Ui\InspectionManagementLabels::state($state))]};
 return $table->columns($columns)->recordActions([EditAction::make()]);
 }
 public static function validatedData(array $data,?Model $record=null): array {
 app(TenantPermissions::class)->authorize('templates.manage');
 $tenant=app(TenantContext::class)->id();
 if($record) abort_unless(static::canEdit($record),403);
 $model=static::getModel();
 $unique=fn($field)=>Rule::unique((new $model)->getTable(),$field)->where('tenant_id',$tenant)->ignore($record?->getKey());
 $exists=fn($table)=>Rule::exists($table,'id')->where('tenant_id',$tenant);
 if($model===InspectionTemplate::class) $rules=['code'=>['required','string','max:50',$unique('code')],'name'=>'required|string|max:150','description'=>'nullable|string|max:5000'];
 elseif($model===InspectionTemplateVersion::class) {
 $rules=['template_id'=>['required',$exists('inspection_templates')],'version'=>['required','integer','min:1','max:2147483647',$unique('version')->where('template_id',$data['template_id']??null)],'title'=>'required|string|max:150','instructions'=>'nullable|string|max:5000'];
 } else {
 $rules=['version_id'=>['required',$exists('inspection_template_versions')->where('status','draft')],'key'=>['required','string','max:50','regex:/^[a-z][a-z0-9_]*$/',$unique('key')->where('version_id',$data['version_id']??null)],'label'=>'required|string|max:255','type'=>['required',Rule::in(array_keys(static::types()))],'position'=>['required','integer','min:1','max:2147483647',$unique('position')->where('version_id',$data['version_id']??null)],'is_required'=>'required|boolean'];
 }
 $valid=validator($data,$rules)->validate();
 if($record) foreach(['template_id','version','version_id'] as $field) if(array_key_exists($field,$valid) && (string)$valid[$field] !== (string)$record->$field) abort(403);
 if ($model===InspectionQuestion::class) $valid['config']=\App\Services\InspectionQuestionRules::config($valid['type'], validator($data,['config'=>'sometimes|array'])->validate()['config']??[]);
 return $valid;
 }
}
