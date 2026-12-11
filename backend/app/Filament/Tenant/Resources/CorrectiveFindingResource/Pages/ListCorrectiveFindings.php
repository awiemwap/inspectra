<?php
namespace App\Filament\Tenant\Resources\CorrectiveFindingResource\Pages;
use App\Filament\Tenant\Resources\CorrectiveFindingResource;
use Filament\Resources\Pages\ListRecords;
final class ListCorrectiveFindings extends ListRecords {protected static string $resource=CorrectiveFindingResource::class; protected function getHeaderActions(): array {return [\Filament\Actions\Action::make('workOrders')->label('Work orders')->visible(fn()=>app(\App\Tenancy\TenantPermissions::class)->allows('inspections.perform'))->url(fn()=>CorrectiveFindingResource::getUrl('workOrders')),\Filament\Actions\Action::make('templates')->label('Action templates')->visible(fn()=>app(\App\Tenancy\TenantPermissions::class)->allows('inspections.verify'))->url(fn()=>\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('templates'))];}
}