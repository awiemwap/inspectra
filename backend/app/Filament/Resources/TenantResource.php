<?php
namespace App\Filament\Resources;
use App\Models\Tenant;
use App\Enums\TenantStatus;
use App\Filament\Resources\TenantResource\Pages;
use App\Filament\Resources\TenantResource\RelationManagers\MembershipsRelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput, Select};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
class TenantResource extends Resource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'tenants';
    protected static ?string $model = Tenant::class;
    public static function canAccess(): bool { return auth()->user()?->is_super_admin === true; }
    public static function canViewAny(): bool { return static::canAccess(); }
    public static function canCreate(): bool { return static::canAccess(); }
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool { return static::canAccess(); }
    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('name')->prefixIcon('heroicon-o-identification')->label(__('core.name'))->required()->maxLength(150),
            TextInput::make('slug')->prefixIcon('heroicon-o-link')->label(__('core.slug'))->required()->maxLength(100)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
            Select::make('timezone')->prefixIcon('heroicon-o-globe-alt')->label(__('core.timezone'))->options(array_combine(timezone_identifiers_list(), timezone_identifiers_list()))->searchable()->required()->default('Asia/Jakarta'),
            Select::make('status')->prefixIcon('heroicon-o-check-circle')->label(__('core.status'))->options(\App\Support\Ui\CoreLabels::options(TenantStatus::cases()))->required()->default('active'),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([TextColumn::make('name')->label(__('core.name'))->searchable()->sortable(), TextColumn::make('slug')->label(__('core.slug'))->searchable(), TextColumn::make('status')->label(__('core.status'))->badge()->formatStateUsing(fn ($state) => \App\Support\Ui\CoreLabels::status($state)), TextColumn::make('memberships_count')->counts('memberships')->label(__('core.members')), TextColumn::make('timezone')->label(__('core.timezone'))])->filters([SelectFilter::make('status')->label(__('core.status'))->options(\App\Support\Ui\CoreLabels::options(TenantStatus::cases()))])->recordActions([EditAction::make()]);
    }
    public static function getRelations(): array { return [MembershipsRelationManager::class]; }
    public static function getPages(): array { return ['index'=>Pages\ListTenants::route('/'), 'create'=>Pages\CreateTenant::route('/create'), 'edit'=>Pages\EditTenant::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.tenant'); }
    public static function getPluralModelLabel(): string { return __('core.tenants'); }
}
