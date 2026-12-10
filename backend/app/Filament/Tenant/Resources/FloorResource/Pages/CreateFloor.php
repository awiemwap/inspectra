<?php
namespace App\Filament\Tenant\Resources\FloorResource\Pages;
use App\Filament\Tenant\Resources\FloorResource;
use Filament\Resources\Pages\CreateRecord;
class CreateFloor extends CreateRecord {
    protected static string $resource = FloorResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\Floor::create(FloorResource::validatedData($data)); }
}
