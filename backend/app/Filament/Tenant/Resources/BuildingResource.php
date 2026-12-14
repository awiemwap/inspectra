<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\BuildingResource\Pages;
class BuildingResource extends LocationResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?int $navigationSort = 20;
    protected static ?string $model = \App\Models\Building::class;
    protected static ?string $parentField = 'site_id';
    protected static ?string $parentModel = \App\Models\Site::class;
    protected static ?string $parentRelation = 'site';
    public static function getPages(): array { return ['index'=>Pages\ListBuildings::route('/'), 'create'=>Pages\CreateBuilding::route('/create'), 'edit'=>Pages\EditBuilding::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.building'); }
    public static function getPluralModelLabel(): string { return __('core.buildings'); }
}
