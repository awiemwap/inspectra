<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AreaResource\Pages;
class AreaResource extends LocationResource {
    protected static ?string $model = \App\Models\Area::class;
    protected static ?string $parentField = 'floor_id';
    protected static ?string $parentModel = \App\Models\Floor::class;
    protected static ?string $parentRelation = 'floor';
    public static function getPages(): array { return ['index'=>Pages\ListAreas::route('/'), 'create'=>Pages\CreateArea::route('/create'), 'edit'=>Pages\EditArea::route('/{record}/edit')]; }
}
