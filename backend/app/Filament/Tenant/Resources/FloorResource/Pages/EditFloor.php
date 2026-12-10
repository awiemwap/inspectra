<?php
namespace App\Filament\Tenant\Resources\FloorResource\Pages;
use App\Filament\Tenant\Resources\FloorResource;
use Filament\Resources\Pages\EditRecord;
class EditFloor extends EditRecord {
    protected static string $resource = FloorResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(FloorResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
