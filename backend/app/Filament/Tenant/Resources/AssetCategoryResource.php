<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AssetCategoryResource\Pages;
class AssetCategoryResource extends AssetBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder-open';
    protected static ?int $navigationSort = 20;
    protected static ?string $model = \App\Models\AssetCategory::class;
    public static function getPages(): array { return ['index'=>Pages\ListAssetCategories::route('/'), 'create'=>Pages\CreateAssetCategory::route('/create'), 'edit'=>Pages\EditAssetCategory::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.asset_category'); }
    public static function getPluralModelLabel(): string { return __('core.asset_categories'); }
}
