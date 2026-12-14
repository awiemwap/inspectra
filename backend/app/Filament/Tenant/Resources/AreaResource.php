<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AreaResource\Pages;
class AreaResource extends LocationResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';
    protected static ?int $navigationSort = 40;
    protected static ?string $model = \App\Models\Area::class;
    protected static ?string $parentField = 'floor_id';
    protected static ?string $parentModel = \App\Models\Floor::class;
    protected static ?string $parentRelation = 'floor';
    public static function getPages(): array { return ['index'=>Pages\ListAreas::route('/'), 'create'=>Pages\CreateArea::route('/create'), 'edit'=>Pages\EditArea::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.area'); }
    public static function getPluralModelLabel(): string { return __('core.areas'); }
}
