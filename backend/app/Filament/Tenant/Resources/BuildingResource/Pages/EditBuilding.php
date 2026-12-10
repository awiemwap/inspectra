<?php
namespace App\Filament\Tenant\Resources\BuildingResource\Pages;
use App\Filament\Tenant\Resources\BuildingResource;
use Filament\Resources\Pages\EditRecord;
class EditBuilding extends EditRecord {
    protected static string $resource = BuildingResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(BuildingResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
