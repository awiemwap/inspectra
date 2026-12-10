<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AssetCategoryResource\Pages;
class AssetCategoryResource extends AssetBaseResource {
    protected static ?string $model = \App\Models\AssetCategory::class;
    public static function getPages(): array { return ['index'=>Pages\ListAssetCategories::route('/'), 'create'=>Pages\CreateAssetCategory::route('/create'), 'edit'=>Pages\EditAssetCategory::route('/{record}/edit')]; }
}
