<?php
namespace App\Filament\Tenant\Resources\InspectionAssignmentResource\Pages;
use App\Filament\Tenant\Resources\InspectionAssignmentResource;
class ListInspectionAssignments extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=InspectionAssignmentResource::class;
 protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
 
}
