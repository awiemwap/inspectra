<?php
namespace App\Filament\Tenant\Resources\LocationGeofenceResource\Pages;
use App\Filament\Tenant\Resources\LocationGeofenceResource;
class EditLocationGeofence extends \Filament\Resources\Pages\EditRecord {protected static string $resource=LocationGeofenceResource::class; protected function mutateFormDataBeforeFill(array $data): array {foreach(array_keys(LocationGeofenceResource::TARGETS) as $key)if(!empty($data[$key]))$data['level']=$key;return $data;} protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record,array $data): \Illuminate\Database\Eloquent\Model {return LocationGeofenceResource::persist($data,$record);}}
