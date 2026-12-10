<?php
namespace App\Filament\Tenant\Resources\FloorResource\Pages;
use App\Filament\Tenant\Resources\FloorResource;
use Filament\Resources\Pages\ListRecords;
class ListFloors extends ListRecords {
    protected static string $resource = FloorResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
