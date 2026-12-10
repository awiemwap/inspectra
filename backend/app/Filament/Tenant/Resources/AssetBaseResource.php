<?php
namespace App\Filament\Tenant\Resources;
use App\Tenancy\{TenantContext, TenantPermissions};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput, Textarea, Select, Toggle};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn, IconColumn};
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Filament\Schemas\Components\Utilities\Get;
abstract class AssetBaseResource extends Resource {
    protected static bool $isScopedToTenant = false;
    protected static string|\UnitEnum|null $navigationGroup = 'Asset Management';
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
            $fields[] = Select::make($field)->relationship(static::$parentRelation, 'name')->searchable(['name','code'])->preload()->required()
                ->rules([fn () => Rule::exists((new $parent)->getTable(), 'id')->where('tenant_id', app(TenantContext::class)->id())]);
        }
        $fields[] = TextInput::make('code')->required()->maxLength(50)->rules([
            fn (Get $get, ?Model $record) => static::codeRule($get, $record),
        ]);
        $fields[] = TextInput::make('name')->required()->maxLength(150);
        if (static::getModel() === \App\Models\Asset::class) {
            $fields[] = Select::make('asset_type_id')->relationship('type', 'name')->searchable(['name','code'])->preload()->required();
            $fields[] = TextInput::make('serial_number')->maxLength(255);
        }
        $fields[] = Textarea::make('description')->maxLength(5000);
        $fields[] = Toggle::make('is_active')->default(true);
        return $schema->components($fields);
    }
    private static function codeRule(Get $get, ?Model $record): \Illuminate\Validation\Rules\Unique {
        $rule = Rule::unique((new (static::getModel()))->getTable(), 'code')->where('tenant_id', app(TenantContext::class)->id());
        if (static::getModel() === \App\Models\AssetType::class) $rule->where('asset_category_id', $get('asset_category_id'));
        if ($record) $rule->ignore($record);
        return $rule;
    }
    public static function table(Table $table): Table {
        $columns = [TextColumn::make('code')->searchable()->sortable(), TextColumn::make('name')->searchable()->sortable()];
        if (static::$parentRelation) $columns[] = TextColumn::make(static::$parentRelation.'.name')->label('Parent');
        if (static::getModel() === \App\Models\Asset::class) { $columns[] = TextColumn::make('type.name')->label('Asset type'); $columns[] = TextColumn::make('serial_number')->searchable(); }
        $columns[] = IconColumn::make('is_active')->boolean();
        return $table->columns($columns)->filters([TernaryFilter::make('is_active')])->recordActions([EditAction::make()]);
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
        return validator($data,$rules)->validate();
    }
}
