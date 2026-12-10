<?php
namespace App\Filament\Tenant\Resources\BuildingResource\Pages;
use App\Filament\Tenant\Resources\BuildingResource;
use Filament\Resources\Pages\ListRecords;
class ListBuildings extends ListRecords {
    protected static string $resource = BuildingResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
