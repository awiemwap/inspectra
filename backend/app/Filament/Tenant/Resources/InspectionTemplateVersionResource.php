<?php
namespace App\Filament\Tenant\Resources;
class InspectionTemplateVersionResource extends InspectionBaseResource {
 protected static ?string $model=\App\Models\InspectionTemplateVersion::class;
 public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table {
  return parent::table($table)->recordActions([
   \Filament\Actions\EditAction::make(),
   ...array_map(fn($action)=>\Filament\Actions\Action::make($action)->label(match($action){'publish'=>'Publish','archive'=>'Archive',default=>'Clone version'})->requiresConfirmation()->visible(fn($record)=>app(\App\Tenancy\TenantPermissions::class)->allows($action==='cloneVersion'?'templates.manage':'templates.publish') && match($action){'publish'=>$record->status==='draft','archive'=>$record->status==='published',default=>true})->action(function($record) use($action){
    try { app(\App\Services\InspectionTemplateLifecycle::class)->$action($record); \Filament\Notifications\Notification::make()->title('Version updated')->success()->send(); }
    catch(\Illuminate\Validation\ValidationException $e){ \Filament\Notifications\Notification::make()->title('Cannot complete action')->body(implode(' | ', $e->validator->errors()->all()))->danger()->send(); }
   }),['publish','archive','cloneVersion'])
  ]);
 }
 public static function getPages(): array { return ['index'=>InspectionTemplateVersionResource\Pages\ListInspectionTemplateVersions::route('/'),'create'=>InspectionTemplateVersionResource\Pages\CreateInspectionTemplateVersion::route('/create'),'edit'=>InspectionTemplateVersionResource\Pages\EditInspectionTemplateVersion::route('/{record}/edit')]; }
}
