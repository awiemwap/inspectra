<?php
namespace App\Filament\Tenant\Resources;
class InspectionTemplateResource extends InspectionBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?int $navigationSort = 50;
 public static function getModelLabel(): string { return __('inspection-management.inspection_template'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.inspection_templates'); }

 protected static ?string $model=\App\Models\InspectionTemplate::class;
 public static function getPages(): array { return ['index'=>InspectionTemplateResource\Pages\ListInspectionTemplates::route('/'),'create'=>InspectionTemplateResource\Pages\CreateInspectionTemplate::route('/create'),'edit'=>InspectionTemplateResource\Pages\EditInspectionTemplate::route('/{record}/edit')]; }
}
