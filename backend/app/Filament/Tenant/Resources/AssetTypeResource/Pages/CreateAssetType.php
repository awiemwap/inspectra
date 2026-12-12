<?php
namespace App\Filament\Tenant\Resources\AssetTypeResource\Pages;
use App\Filament\Tenant\Resources\AssetTypeResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAssetType extends CreateRecord {
    protected static string $resource = AssetTypeResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { 
        try {
            return \App\Models\AssetType::create(AssetTypeResource::validatedData($data));
        } catch (\Illuminate\Validation\ValidationException $exception) {
            \Filament\Notifications\Notification::make()->title(__('core.validation_failed'))->body(implode(' | ', $exception->validator->errors()->all()))->danger()->persistent()->send();
            throw $exception;
        }
    }
}
