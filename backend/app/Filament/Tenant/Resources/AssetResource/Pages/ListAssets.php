<?php
namespace App\Filament\Tenant\Resources\AssetResource\Pages;
use App\Filament\Tenant\Resources\AssetResource;
use Filament\Resources\Pages\ListRecords;
class ListAssets extends ListRecords {
    protected static string $resource = AssetResource::class;
    protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
}
