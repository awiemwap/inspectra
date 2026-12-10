<?php
namespace App\Filament\Tenant\Resources\InspectionScheduleResource\Pages;
use App\Filament\Tenant\Resources\InspectionScheduleResource;
class CreateInspectionSchedule extends \Filament\Resources\Pages\CreateRecord { protected static string $resource=InspectionScheduleResource::class; protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return InspectionScheduleResource::persist($data); } }
