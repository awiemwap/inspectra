<?php
namespace App\Filament\Tenant\Resources\InspectionQuestionResource\Pages;
use App\Filament\Tenant\Resources\InspectionQuestionResource;
class ListInspectionQuestions extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=InspectionQuestionResource::class;
 protected function getHeaderActions(): array { return [\Filament\Actions\CreateAction::make()]; }
 
}
