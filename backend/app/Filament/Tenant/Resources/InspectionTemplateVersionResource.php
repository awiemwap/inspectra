<?php
namespace App\Filament\Tenant\Resources;
class InspectionTemplateVersionResource extends InspectionBaseResource {
 protected static ?string $model=\App\Models\InspectionTemplateVersion::class;
 public static function getPages(): array { return ['index'=>InspectionTemplateVersionResource\Pages\ListInspectionTemplateVersions::route('/'),'create'=>InspectionTemplateVersionResource\Pages\CreateInspectionTemplateVersion::route('/create'),'edit'=>InspectionTemplateVersionResource\Pages\EditInspectionTemplateVersion::route('/{record}/edit')]; }
}
