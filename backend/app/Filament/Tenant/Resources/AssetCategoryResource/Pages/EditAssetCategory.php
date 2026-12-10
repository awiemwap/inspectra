<?php
namespace App\Filament\Tenant\Resources\AssetCategoryResource\Pages;
use App\Filament\Tenant\Resources\AssetCategoryResource;
use Filament\Resources\Pages\EditRecord;
class EditAssetCategory extends EditRecord {
    protected static string $resource = AssetCategoryResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(AssetCategoryResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
