<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\FloorResource\Pages;
class FloorResource extends LocationResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?int $navigationSort = 30;
    protected static ?string $model = \App\Models\Floor::class;
    protected static ?string $parentField = 'building_id';
    protected static ?string $parentModel = \App\Models\Building::class;
    protected static ?string $parentRelation = 'building';
    public static function getPages(): array { return ['index'=>Pages\ListFloors::route('/'), 'create'=>Pages\CreateFloor::route('/create'), 'edit'=>Pages\EditFloor::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.floor'); }
    public static function getPluralModelLabel(): string { return __('core.floors'); }
}
