<?php
namespace App\Filament\Tenant\Resources\InspectionTemplateResource\Pages;
use App\Filament\Tenant\Resources\InspectionTemplateResource;
class ListInspectionTemplates extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=InspectionTemplateResource::class;
 protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
 
}
