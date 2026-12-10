<?php
namespace App\Filament\Tenant\Resources\AssetResource\Pages;
use App\Filament\Tenant\Resources\AssetResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAsset extends CreateRecord {
    protected static string $resource = AssetResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\Asset::create(AssetResource::validatedData($data)); }
}
