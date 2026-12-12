<?php
namespace App\Filament\Tenant\Resources\InspectionQuestionResource\Pages;
use App\Filament\Tenant\Resources\InspectionQuestionResource;
class CreateInspectionQuestion extends \Filament\Resources\Pages\CreateRecord {
 protected static string $resource=InspectionQuestionResource::class;
 protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\InspectionQuestion::create($this->validated($data)); }
 private function validated(array $data,?\Illuminate\Database\Eloquent\Model $record=null): array {
 try { return InspectionQuestionResource::validatedData($data,$record); } catch (\Illuminate\Validation\ValidationException $e) {
 \Filament\Notifications\Notification::make()->title(__('inspection-management.validation_failed'))->body(implode(' | ', $e->validator->errors()->all()))->danger()->send();
 throw \Illuminate\Validation\ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn($messages,$key)=>['data.'.$key=>$messages])->all());
 } }
}
