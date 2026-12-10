<?php
namespace App\Filament\Tenant\Resources\SiteResource\Pages;
use App\Filament\Tenant\Resources\SiteResource;
use Filament\Resources\Pages\ListRecords;
class ListSites extends ListRecords {
    protected static string $resource = SiteResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
