<?php
namespace App\Filament\Tenant\Resources\AssetCategoryResource\Pages;
use App\Filament\Tenant\Resources\AssetCategoryResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAssetCategory extends CreateRecord {
    protected static string $resource = AssetCategoryResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\AssetCategory::create(AssetCategoryResource::validatedData($data)); }
}
