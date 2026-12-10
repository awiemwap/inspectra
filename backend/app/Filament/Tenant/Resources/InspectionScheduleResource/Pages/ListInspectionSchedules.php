<?php
namespace App\Filament\Tenant\Resources\InspectionScheduleResource\Pages;
use App\Filament\Tenant\Resources\InspectionScheduleResource;
class ListInspectionSchedules extends \Filament\Resources\Pages\ListRecords { protected static string $resource=InspectionScheduleResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
