<?php
namespace App\Filament\Tenant\Resources\AssetResource\Pages;
use App\Filament\Tenant\Resources\AssetResource;
use Filament\Resources\Pages\CreateRecord;
class CreateAsset extends CreateRecord {
    protected static string $resource = AssetResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { 
        try {
            return \App\Models\Asset::create(AssetResource::validatedData($data));
        } catch (\Illuminate\Validation\ValidationException $exception) {
            \Filament\Notifications\Notification::make()->title(__('core.validation_failed'))->body(implode(' | ', $exception->validator->errors()->all()))->danger()->persistent()->send();
            throw $exception;
        }
    }
}
