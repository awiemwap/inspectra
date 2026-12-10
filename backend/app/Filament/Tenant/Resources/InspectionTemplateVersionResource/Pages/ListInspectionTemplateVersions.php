<?php
namespace App\Filament\Tenant\Resources\InspectionTemplateVersionResource\Pages;
use App\Filament\Tenant\Resources\InspectionTemplateVersionResource;
class ListInspectionTemplateVersions extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=InspectionTemplateVersionResource::class;
 protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
 
}
