<?php
namespace App\Filament\Tenant\Resources\AssetTypeResource\Pages;
use App\Filament\Tenant\Resources\AssetTypeResource;
use Filament\Resources\Pages\EditRecord;
class EditAssetType extends EditRecord {
    protected static string $resource = AssetTypeResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { 
        try {
            $record->fill(AssetTypeResource::validatedData($data,$record))->saveOrFail(); return $record;
        } catch (\Illuminate\Validation\ValidationException $exception) {
            \Filament\Notifications\Notification::make()->title(__('core.validation_failed'))->body(implode(' | ', $exception->validator->errors()->all()))->danger()->persistent()->send();
            throw $exception;
        }
    }
}
