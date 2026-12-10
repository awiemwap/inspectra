<?php
namespace App\Filament\Tenant\Resources\AssetTypeResource\Pages;
use App\Filament\Tenant\Resources\AssetTypeResource;
use Filament\Resources\Pages\EditRecord;
class EditAssetType extends EditRecord {
    protected static string $resource = AssetTypeResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(AssetTypeResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
