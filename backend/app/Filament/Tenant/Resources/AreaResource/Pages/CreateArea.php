<?php
namespace App\Filament\Tenant\Resources\AreaResource\Pages;
use App\Filament\Tenant\Resources\AreaResource;
use Filament\Resources\Pages\CreateRecord;
class CreateArea extends CreateRecord {
    protected static string $resource = AreaResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\Area::create(AreaResource::validatedData($data)); }
}
