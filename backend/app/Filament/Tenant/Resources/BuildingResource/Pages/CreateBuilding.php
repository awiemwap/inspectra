<?php
namespace App\Filament\Tenant\Resources\BuildingResource\Pages;
use App\Filament\Tenant\Resources\BuildingResource;
use Filament\Resources\Pages\CreateRecord;
class CreateBuilding extends CreateRecord {
    protected static string $resource = BuildingResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\Building::create(BuildingResource::validatedData($data)); }
}
