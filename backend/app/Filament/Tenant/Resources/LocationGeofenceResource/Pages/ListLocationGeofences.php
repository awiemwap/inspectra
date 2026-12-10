<?php
namespace App\Filament\Tenant\Resources\LocationGeofenceResource\Pages;
use App\Filament\Tenant\Resources\LocationGeofenceResource;
class ListLocationGeofences extends \Filament\Resources\Pages\ListRecords {protected static string $resource=LocationGeofenceResource::class; protected function getHeaderActions(): array {return [\Filament\Actions\CreateAction::make()];}}
