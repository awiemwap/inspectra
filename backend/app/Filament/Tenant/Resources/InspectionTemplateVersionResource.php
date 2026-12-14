<?php
namespace App\Filament\Tenant\Resources;
class InspectionTemplateVersionResource extends InspectionBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?int $navigationSort = 60;
 public static function getModelLabel(): string { return __('inspection-management.template_version'); }
 public static function getPluralModelLabel(): string { return __('inspection-management.template_versions'); }

 protected static ?string $model=\App\Models\InspectionTemplateVersion::class;
 public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table {
  return parent::table($table)->recordActions([
   \Filament\Actions\EditAction::make(),
   ...array_map(fn($action)=>\Filament\Actions\Action::make($action)->label(match($action){'publish'=>__('inspection-management.publish'),'archive'=>__('inspection-management.archive'),default=>__('inspection-management.clone_version')})->requiresConfirmation()->visible(fn($record)=>app(\App\Tenancy\TenantPermissions::class)->allows($action==='cloneVersion'?'templates.manage':'templates.publish') && match($action){'publish'=>$record->status==='draft','archive'=>$record->status==='published',default=>true})->action(function($record) use($action){
    try { app(\App\Services\InspectionTemplateLifecycle::class)->$action($record); \Filament\Notifications\Notification::make()->title(__('inspection-management.version_updated'))->success()->send(); }
    catch(\Illuminate\Validation\ValidationException $e){ \Filament\Notifications\Notification::make()->title(__('inspection-management.cannot_complete_action'))->body(implode(' | ', $e->validator->errors()->all()))->danger()->send(); }
   }),['publish','archive','cloneVersion'])
  ]);
 }
 public static function getPages(): array { return ['index'=>InspectionTemplateVersionResource\Pages\ListInspectionTemplateVersions::route('/'),'create'=>InspectionTemplateVersionResource\Pages\CreateInspectionTemplateVersion::route('/create'),'edit'=>InspectionTemplateVersionResource\Pages\EditInspectionTemplateVersion::route('/{record}/edit')]; }
}
