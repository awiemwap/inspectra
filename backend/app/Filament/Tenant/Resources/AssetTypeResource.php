<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AssetTypeResource\Pages;
class AssetTypeResource extends AssetBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?int $navigationSort = 30;
    protected static ?string $model = \App\Models\AssetType::class;
    protected static ?string $parentField = 'asset_category_id';
    protected static ?string $parentModel = \App\Models\AssetCategory::class;
    protected static ?string $parentRelation = 'category';
    public static function getPages(): array { return ['index'=>Pages\ListAssetTypes::route('/'), 'create'=>Pages\CreateAssetType::route('/create'), 'edit'=>Pages\EditAssetType::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.asset_type'); }
    public static function getPluralModelLabel(): string { return __('core.asset_types'); }
}
