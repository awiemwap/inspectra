<?php
namespace App\Filament\Tenant\Resources;
use App\Tenancy\{TenantContext, TenantPermissions};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput, Textarea, Select, Toggle, Repeater, DatePicker};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn, IconColumn};
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Filament\Schemas\Components\Utilities\Get;
abstract class AssetBaseResource extends Resource {
    protected static bool $isScopedToTenant = false;
    public static function getNavigationGroup(): string|\UnitEnum|null { return 'assets'; }
    protected static ?string $parentField = null;
    protected static ?string $parentModel = null;
    protected static ?string $parentRelation = null;
    public static function canAccess(): bool { return static::canViewAny(); }
    public static function canViewAny(): bool { return app(TenantPermissions::class)->allows('assets.view'); }
    public static function canCreate(): bool { return app(TenantPermissions::class)->allows('assets.manage'); }
    public static function canEdit(Model $record): bool { return static::canCreate() && (string) $record->tenant_id === app(TenantContext::class)->id(); }
    public static function canView(Model $record): bool { return static::canViewAny() && (string) $record->tenant_id === app(TenantContext::class)->id(); }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }
    public static function form(Schema $schema): Schema {
        $fields = [];
        if ($field = static::$parentField) {
            $parent = static::$parentModel;
            $fields[] = Select::make($field)->prefixIcon('heroicon-o-link')->relationship(static::$parentRelation, 'name')->searchable(['name','code'])->preload()->required()
                ->rules([fn () => Rule::exists((new $parent)->getTable(), 'id')->where('tenant_id', app(TenantContext::class)->id())]);
        }
        $fields[] = TextInput::make('code')->prefixIcon('heroicon-o-hashtag')->label(__('core.code'))->required()->maxLength(50)->rules([
            fn (Get $get, ?Model $record) => static::codeRule($get, $record),
        ]);
        $fields[] = TextInput::make('name')->prefixIcon('heroicon-o-identification')->label(__('core.name'))->required()->maxLength(150);
        if (static::getModel() === \App\Models\Asset::class) {
            $fields[] = Select::make('asset_type_id')->prefixIcon('heroicon-o-tag')->label(__('core.asset_type'))->relationship('type', 'name')->searchable(['name','code'])->preload()->required()->live()->afterStateUpdated(fn (\Filament\Schemas\Components\Utilities\Set $set) => $set('attributes_data', []))->disabled(fn (?Model $record) => $record !== null)->dehydrated();
            $fields[] = TextInput::make('serial_number')->prefixIcon('heroicon-o-hashtag')->label(__('core.serial_number'))->maxLength(255);
        }
        if (static::getModel() === \App\Models\AssetType::class) {
            $fields[] = Repeater::make('attribute_schema')->label(__('core.attribute_schema'))->defaultItems(0)->maxItems(30)->schema([
                TextInput::make('key')->prefixIcon('heroicon-o-key')->label(__('core.key'))->required()->maxLength(50), TextInput::make('label')->prefixIcon('heroicon-o-tag')->label(__('core.label'))->required()->maxLength(100),
                Select::make('type')->prefixIcon('heroicon-o-tag')->label(__('core.type'))->options(array_combine(['text','number','date','boolean','select','textarea'],[__('core.text'),__('core.number'),__('core.date'),__('core.boolean'),__('core.select'),__('core.textarea')]))->required()->live(),
                TextInput::make('unit')->prefixIcon('heroicon-o-scale')->label(__('core.unit'))->maxLength(30), Toggle::make('required')->label(__('core.required'))->default(false),
                Textarea::make('options')->label(__('core.options'))->helperText(__('core.one_option_per_line'))->visible(fn (Get $get) => $get('type') === 'select'),
            ])->disabled(fn (?Model $record) => $record && \App\Models\Asset::query()->where('asset_type_id',$record->getKey())->exists())->columnSpanFull();
        }
        if (static::getModel() === \App\Models\Asset::class) {
            $fields[] = \Filament\Schemas\Components\Section::make(__('core.specifications'))->icon('heroicon-o-adjustments-horizontal')->schema(function (Get $get): array {
                $type = $get('asset_type_id') ? \App\Models\AssetType::find($get('asset_type_id')) : null;
                $fields=[];
                foreach ($type?->attribute_schema ?? [] as $row) {
                    $key='attributes_data.'.$row['key'];
                    $field=match($row['type']) {
                        'number'=>TextInput::make($key)->numeric(), 'date'=>DatePicker::make($key), 'boolean'=>Select::make($key)->options([0=>__('core.no'),1=>__('core.yes')]), 'select'=>Select::make($key)->options(\App\Services\AssetAttributes::options($row)), 'textarea'=>Textarea::make($key)->maxLength(5000), default=>TextInput::make($key)->maxLength(255),
                    };
                    $fields[]=$field->label($row['label'].(!empty($row['unit'])?' ('.$row['unit'].')':''))->required($row['required']);
                }
                return $fields;
            })->columnSpanFull();
        }
        $fields[] = Textarea::make('description')->label(__('core.description'))->maxLength(5000);
        $fields[] = Toggle::make('is_active')->label(__('core.is_active'))->default(true);
        return $schema->components($fields);
    }
    private static function codeRule(Get $get, ?Model $record): \Illuminate\Validation\Rules\Unique {
        $rule = Rule::unique((new (static::getModel()))->getTable(), 'code')->where('tenant_id', app(TenantContext::class)->id());
        if (static::getModel() === \App\Models\AssetType::class) $rule->where('asset_category_id', $get('asset_category_id'));
        if ($record) $rule->ignore($record);
        return $rule;
    }
    public static function table(Table $table): Table {
        $columns = [TextColumn::make('code')->label(__('core.code'))->searchable()->sortable(), TextColumn::make('name')->label(__('core.name'))->searchable()->sortable()];
        if (static::$parentRelation) $columns[] = TextColumn::make(static::$parentRelation.'.name')->label(__('core.parent'));
        if (static::getModel() === \App\Models\Asset::class) { $columns[] = TextColumn::make('type.name')->label(__('core.asset_type')); $columns[] = TextColumn::make('serial_number')->label(__('core.serial_number'))->searchable(); }
        $columns[] = IconColumn::make('is_active')->label(__('core.is_active'))->boolean();
        return $table->columns($columns)->filters([TernaryFilter::make('is_active')->label(__('core.is_active'))])->recordActions([EditAction::make()]);
    }
    public static function validatedData(array $data, ?Model $record = null): array {
        app(TenantPermissions::class)->authorize('assets.manage');
        $tenant = app(TenantContext::class)->id();
        if ($record) abort_unless((string) $record->tenant_id === $tenant, 403);
        $model = static::getModel();
        $unique = Rule::unique((new $model)->getTable(), 'code')->where('tenant_id', $tenant);
        $rules = ['name'=>'required|string|max:150','description'=>'nullable|string|max:5000','is_active'=>'required|boolean'];
        if ($field = static::$parentField) {
            $parent = static::$parentModel;
            $rules[$field] = ['required','string',Rule::exists((new $parent)->getTable(),'id')->where('tenant_id',$tenant)];
            if (static::getModel() === \App\Models\AssetType::class) $unique->where($field,$data[$field] ?? null);
        }
        if ($model === \App\Models\Asset::class) {
            $rules['asset_type_id'] = ['required','string',Rule::exists('asset_types','id')->where('tenant_id',$tenant)];
            $rules['serial_number'] = 'nullable|string|max:255';
        }
        if ($record) $unique->ignore($record);
        $rules['code'] = ['required','string','max:50',$unique];
        $validated = validator($data,$rules)->validate();
        if ($model === \App\Models\AssetType::class && array_key_exists('attribute_schema',$data)) {
            $schema = \App\Services\AssetAttributes::schema(validator($data,['attribute_schema'=>'array'])->validate()['attribute_schema']);
            if ($record && \App\Models\Asset::query()->where('asset_type_id',$record->getKey())->exists() && $schema != ($record->attribute_schema ?? [])) throw \Illuminate\Validation\ValidationException::withMessages(['attribute_schema'=>'Schema locked: assets already exist.']);
            $validated['attribute_schema']=$schema;
        }
        if ($model === \App\Models\Asset::class) {
            if ($record && $record->asset_type_id !== $validated['asset_type_id']) throw \Illuminate\Validation\ValidationException::withMessages(['asset_type_id'=>'Asset type cannot be changed.']);
            $type=\App\Models\AssetType::findOrFail($validated['asset_type_id']);
            if ($type->attribute_schema) {
                $values=validator($data,['attributes_data'=>'sometimes|array'])->validate()['attributes_data'] ?? [];
                $validated['attributes_data']=\App\Services\AssetAttributes::values($type->attribute_schema,$values);
            }
        }
        return $validated;
    }
}
