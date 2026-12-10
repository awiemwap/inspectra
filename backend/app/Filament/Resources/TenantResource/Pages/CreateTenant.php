<?php
namespace App\Filament\Resources\TenantResource\Pages;
use App\Filament\Resources\TenantResource;
use Filament\Resources\Pages\CreateRecord;
class CreateTenant extends CreateRecord {
    protected static string $resource = TenantResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model {
        abort_unless(auth()->user()?->is_super_admin === true, 403);
        $tenant = new \App\Models\Tenant();
        $tenant->fill(\Illuminate\Support\Arr::only($data, ['name','slug','timezone']));
        $tenant->status = \App\Enums\TenantStatus::from($data['status']);
        $tenant->saveOrFail(); return $tenant;
    }
}
