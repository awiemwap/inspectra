<?php
namespace App\Filament\Tenant\Resources;
class InspectionQuestionResource extends InspectionBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?int $navigationSort = 70;
 public static function getModelLabel(): string { return __('inspection-management.inspection_question'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.inspection_questions'); }

 protected static ?string $model=\App\Models\InspectionQuestion::class;
 public static function getPages(): array { return ['index'=>InspectionQuestionResource\Pages\ListInspectionQuestions::route('/'),'create'=>InspectionQuestionResource\Pages\CreateInspectionQuestion::route('/create'),'edit'=>InspectionQuestionResource\Pages\EditInspectionQuestion::route('/{record}/edit')]; }
}
