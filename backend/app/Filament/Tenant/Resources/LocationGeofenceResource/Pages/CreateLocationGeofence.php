<?php
namespace App\Filament\Tenant\Resources\LocationGeofenceResource\Pages;
use App\Filament\Tenant\Resources\LocationGeofenceResource;
class CreateLocationGeofence extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=LocationGeofenceResource::class; protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model {return LocationGeofenceResource::persist($data);}}
