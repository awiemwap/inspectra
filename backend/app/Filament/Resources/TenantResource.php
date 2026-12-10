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
    protected static ?string $model = Tenant::class;
    public static function canAccess(): bool { return auth()->user()?->is_super_admin === true; }
    public static function canViewAny(): bool { return static::canAccess(); }
    public static function canCreate(): bool { return static::canAccess(); }
    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool { return static::canAccess(); }
    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }
    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(150),
            TextInput::make('slug')->required()->maxLength(100)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
            Select::make('timezone')->options(array_combine(timezone_identifiers_list(), timezone_identifiers_list()))->searchable()->required()->default('Asia/Jakarta'),
            Select::make('status')->options(array_column(TenantStatus::cases(), 'value', 'value'))->required()->default('active'),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('slug')->searchable(), TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => $state instanceof TenantStatus ? $state->value : $state), TextColumn::make('memberships_count')->counts('memberships')->label('Members'), TextColumn::make('timezone')])->filters([SelectFilter::make('status')->options(array_column(TenantStatus::cases(), 'value', 'value'))])->recordActions([EditAction::make()]);
    }
    public static function getRelations(): array { return [MembershipsRelationManager::class]; }
    public static function getPages(): array { return ['index'=>Pages\ListTenants::route('/'), 'create'=>Pages\CreateTenant::route('/create'), 'edit'=>Pages\EditTenant::route('/{record}/edit')]; }
}
