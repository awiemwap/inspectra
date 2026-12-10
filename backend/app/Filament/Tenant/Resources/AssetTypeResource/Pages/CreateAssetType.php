<?php
namespace App\Filament\Tenant\Resources\AssetTypeResource\Pages;
use App\Filament\Tenant\Resources\AssetTypeResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAssetType extends CreateRecord {
    protected static string $resource = AssetTypeResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\AssetType::create(AssetTypeResource::validatedData($data)); }
}
