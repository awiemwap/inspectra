<?php
namespace App\Filament\Tenant\Resources\SiteResource\Pages;
use App\Filament\Tenant\Resources\SiteResource;
use Filament\Resources\Pages\EditRecord;
class EditSite extends EditRecord {
    protected static string $resource = SiteResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model { $record->fill(SiteResource::validatedData($data,$record))->saveOrFail(); return $record; }
}
