<?php
namespace App\Filament\Tenant\Resources\SiteResource\Pages;
use App\Filament\Tenant\Resources\SiteResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSite extends CreateRecord {
    protected static string $resource = SiteResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model { return \App\Models\Site::create(SiteResource::validatedData($data)); }
}
