<?php
namespace App\Filament\Tenant\Resources\InspectionScheduleResource\Pages;
use App\Filament\Tenant\Resources\InspectionScheduleResource;
class EditInspectionSchedule extends \Filament\Resources\Pages\EditRecord { protected static string $resource=InspectionScheduleResource::class; protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record,array $data): \Illuminate\Database\Eloquent\Model { return InspectionScheduleResource::persist($data,$record); } }
