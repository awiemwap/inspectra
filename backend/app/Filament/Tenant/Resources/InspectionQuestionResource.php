<?php
namespace App\Filament\Tenant\Resources;
class InspectionQuestionResource extends InspectionBaseResource {
 protected static ?string $model=\App\Models\InspectionQuestion::class;
 public static function getPages(): array { return ['index'=>InspectionQuestionResource\Pages\ListInspectionQuestions::route('/'),'create'=>InspectionQuestionResource\Pages\CreateInspectionQuestion::route('/create'),'edit'=>InspectionQuestionResource\Pages\EditInspectionQuestion::route('/{record}/edit')]; }
}
