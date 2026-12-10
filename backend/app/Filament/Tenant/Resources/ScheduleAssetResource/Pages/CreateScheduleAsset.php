<?php
namespace App\Filament\Tenant\Resources\ScheduleAssetResource\Pages;
use App\Filament\Tenant\Resources\ScheduleAssetResource;
class CreateScheduleAsset extends \Filament\Resources\Pages\CreateRecord { protected static string $resource=ScheduleAssetResource::class; protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return ScheduleAssetResource::add($data); } }
