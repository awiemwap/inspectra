<?php
namespace App\Filament\Resources\TenantResource\Pages;
use App\Filament\Resources\TenantResource;
use Filament\Resources\Pages\EditRecord;
class EditTenant extends EditRecord {
    protected static string $resource = TenantResource::class;
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model {
        abort_unless(auth()->user()?->is_super_admin === true, 403);
        $record->fill(\Illuminate\Support\Arr::only($data, ['name','slug','timezone']));
        $record->status = \App\Enums\TenantStatus::from($data['status']);
        $record->saveOrFail(); return $record;
    }
}
