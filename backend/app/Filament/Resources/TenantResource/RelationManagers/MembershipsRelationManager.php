<?php
namespace App\Filament\Resources\TenantResource\RelationManagers;
use App\Models\{TenantMembership, User};
use App\Enums\{TenantRole, MembershipStatus};
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\{CreateAction, EditAction};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
class MembershipsRelationManager extends RelationManager {
    protected static string $relationship = 'memberships';
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool { return auth()->user()?->is_super_admin === true; }
    public function form(Schema $schema): Schema {
        return $schema->components([
            Select::make('user_id')
    ->label('User')
    ->relationship(
        name: 'user',
        titleAttribute: 'name'
    )
    ->getOptionLabelFromRecordUsing(
        fn (Model $record): string =>
            "{$record->name} ({$record->email})"
    )
    ->searchable(['name', 'email'])
    ->preload()
    ->optionsLimit(50)
    ->required()
    ->exists('users', 'id')
    ->disabledOn('edit'),
            Select::make('role')->options(array_column(TenantRole::cases(),'value','value'))->default('viewer')->required(),
            Select::make('status')->options(array_column(MembershipStatus::cases(),'value','value'))->default('inactive')->required(),
        ]);
    }
    public function table(Table $table): Table {
        return $table->columns([TextColumn::make('user.email')->searchable(), TextColumn::make('role')->badge()->formatStateUsing(fn($state)=>$state instanceof TenantRole ? $state->value : $state), TextColumn::make('status')->badge()->formatStateUsing(fn($state)=>$state instanceof MembershipStatus ? $state->value : $state)])->headerActions([
            CreateAction::make()->using(function(array $data): Model {
                abort_unless(auth()->user()?->is_super_admin === true,403);
                $tenant = $this->getOwnerRecord();
                if ($tenant->memberships()->where('user_id',$data['user_id'])->exists()) { throw ValidationException::withMessages(['user_id'=>'User already belongs to this tenant.']); }
                $record = new TenantMembership(); $record->tenant_id = $tenant->getKey(); $record->user_id = User::findOrFail($data['user_id'])->getKey();
                $record->role = TenantRole::from($data['role']); $record->status = MembershipStatus::from($data['status']);
                if ($record->status === MembershipStatus::Active) { $record->joined_at = now(); }
                $record->saveOrFail(); return $record;
            }),
        ])->recordActions([
            EditAction::make()->using(function(Model $record,array $data): Model {
                abort_unless(auth()->user()?->is_super_admin === true && (string)$record->tenant_id === (string)$this->getOwnerRecord()->getKey(),403);
                $record->role = TenantRole::from($data['role']); $record->status = MembershipStatus::from($data['status']);
                if ($record->status === MembershipStatus::Active && !$record->joined_at) { $record->joined_at = now(); }
                $record->saveOrFail(); return $record;
            }),
        ]);
    }
}
