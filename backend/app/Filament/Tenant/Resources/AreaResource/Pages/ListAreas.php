<?php
namespace App\Filament\Tenant\Resources\AreaResource\Pages;
use App\Filament\Tenant\Resources\AreaResource;
use Filament\Resources\Pages\ListRecords;
class ListAreas extends ListRecords {
    protected static string $resource = AreaResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
