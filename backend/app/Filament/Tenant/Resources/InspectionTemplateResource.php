<?php
namespace App\Filament\Tenant\Resources;
class InspectionTemplateResource extends InspectionBaseResource {
 protected static ?string $model=\App\Models\InspectionTemplate::class;
 public static function getPages(): array { return ['index'=>InspectionTemplateResource\Pages\ListInspectionTemplates::route('/'),'create'=>InspectionTemplateResource\Pages\CreateInspectionTemplate::route('/create'),'edit'=>InspectionTemplateResource\Pages\EditInspectionTemplate::route('/{record}/edit')]; }
}
