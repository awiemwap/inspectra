<?php
namespace App\Filament\Tenant\Resources\AssetTypeResource\Pages;
use App\Filament\Tenant\Resources\AssetTypeResource;
use Filament\Resources\Pages\ListRecords;
class ListAssetTypes extends ListRecords {
    protected static string $resource = AssetTypeResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
