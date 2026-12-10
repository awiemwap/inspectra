<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AssetResource\Pages;
class AssetResource extends AssetBaseResource {
    protected static ?string $model = \App\Models\Asset::class;
    protected static ?string $parentField = 'area_id';
    protected static ?string $parentModel = \App\Models\Area::class;
    protected static ?string $parentRelation = 'area';
    protected static ?string $navigationLabel = 'Asset Registry';
    public static function getPages(): array { return ['index'=>Pages\ListAssets::route('/'), 'create'=>Pages\CreateAsset::route('/create'), 'edit'=>Pages\EditAsset::route('/{record}/edit')]; }
}
