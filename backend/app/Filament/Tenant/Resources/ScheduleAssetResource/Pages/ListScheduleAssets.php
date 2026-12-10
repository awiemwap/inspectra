<?php
namespace App\Filament\Tenant\Resources\ScheduleAssetResource\Pages;
use App\Filament\Tenant\Resources\ScheduleAssetResource;
class ListScheduleAssets extends \Filament\Resources\Pages\ListRecords { protected static string $resource=ScheduleAssetResource::class; protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; } }
