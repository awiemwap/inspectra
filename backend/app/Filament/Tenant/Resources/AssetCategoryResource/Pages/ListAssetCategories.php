<?php
namespace App\Filament\Tenant\Resources\AssetCategoryResource\Pages;
use App\Filament\Tenant\Resources\AssetCategoryResource;
use Filament\Resources\Pages\ListRecords;
class ListAssetCategories extends ListRecords {
    protected static string $resource = AssetCategoryResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
