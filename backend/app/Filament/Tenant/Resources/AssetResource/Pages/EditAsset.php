<?php
namespace App\Filament\Tenant\Resources\AssetResource\Pages;
use App\Filament\Tenant\Resources\AssetResource;
use Filament\Resources\Pages\EditRecord;
class EditAsset extends EditRecord {
    protected static string $resource = AssetResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(AssetResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
