<?php
namespace App\Filament\Tenant\Resources\AreaResource\Pages;
use App\Filament\Tenant\Resources\AreaResource;
use Filament\Resources\Pages\EditRecord;
class EditArea extends EditRecord {
    protected static string $resource = AreaResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(AreaResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
