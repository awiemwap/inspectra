<?php
namespace App\Filament\Tenant\Resources;
use App\Models\CorrectiveFinding;
use App\Services\CorrectiveFindingRegistry;
use App\Tenancy\TenantPermissions;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\{Action,BulkAction};
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\{Builder,Model};
final class CorrectiveFindingResource extends Resource {
 protected static ?string $model=CorrectiveFinding::class;
 protected static bool $isScopedToTenant=false;
 protected static string|\UnitEnum|null $navigationGroup='Finding Management';
 protected static ?string $navigationLabel='Finding Registry';
 public static function canAccess(): bool{return static::canViewAny();}
 public static function canViewAny(): bool{return app(TenantPermissions::class)->allows('templates.view');}
 public static function canView(Model $record): bool{return static::canViewAny()&&static::getEloquentQuery()->where('corrective_findings.id',$record->id)->exists();}
 public static function canCreate(): bool{return false;}
 public static function canEdit(Model $record): bool{return false;}
 public static function canDelete(Model $record): bool{return false;}
 public static function canDeleteAny(): bool{return false;}
 public static function getEloquentQuery(): Builder{return app(CorrectiveFindingRegistry::class)->query();}
 public static function table(Table $table): Table{return $table->columns([
 TextColumn::make('asset_code')->label('Asset code')->searchable(query:fn(Builder $query,string $search)=>$query->where('a.code','like','%'.$search.'%')),
 TextColumn::make('asset_name')->searchable(query:fn(Builder $query,string $search)=>$query->where('a.name','like','%'.$search.'%')),
 TextColumn::make('area_name')->label('Area'),
 TextColumn::make('question')->state(fn(CorrectiveFinding $record)=>json_decode($record->source_detail,true)['label']??'—'),
 TextColumn::make('status')->badge(),TextColumn::make('severity')->badge(),TextColumn::make('opened_at')->dateTime()->timezone('UTC')->label('Opened (UTC)')
 ])->defaultSort('corrective_findings.opened_at','desc')->filters([
 SelectFilter::make('status')->options(['open'=>'Open','closed'=>'Closed'])->query(fn(Builder $query,array $data)=>$query->when($data['value']??null,fn($q,$v)=>$q->where('corrective_findings.status',$v))),
 SelectFilter::make('severity')->options(['unclassified'=>'Unclassified','low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'])->query(fn(Builder $query,array $data)=>$query->when($data['value']??null,fn($q,$v)=>$q->where('corrective_findings.severity',$v)))
 ])->recordActions([Action::make('detail')->label('Finding detail')->url(fn(CorrectiveFinding $record)=>static::getUrl('detail',['record'=>$record->id]))])->toolbarActions([
 BulkAction::make('bulkPlanning')->label('Bulk risk / action planning')->visible(fn()=>app(TenantPermissions::class)->allows('inspections.verify'))->action(function(Collection $records, $livewire){
 $ids=$records->modelKeys(); app(\App\Services\BulkFindingPlanning::class)->preview($ids);
 $livewire->redirect(static::getUrl('bulk',['ids'=>implode(',',$ids)]));
 }),BulkAction::make('bulkApproval')->label('Bulk approval / grouping')->visible(fn()=>app(TenantPermissions::class)->allows('inspections.verify'))->action(function(Collection $records,$livewire){
 $ids=$records->modelKeys();app(\App\Services\BulkFindingApproval::class)->preview($ids);$livewire->redirect(static::getUrl('approval',['ids'=>implode(',',$ids)]));
 }),BulkAction::make('workOrder')->label('Create grouped work order')->visible(fn()=>app(TenantPermissions::class)->allows('inspections.verify'))->action(function(Collection $records,$livewire){$ids=$records->modelKeys();app(\App\Services\GroupedWorkOrders::class)->preview($ids);$livewire->redirect(static::getUrl('workOrders',['ids'=>implode(',',$ids)]));})]);}
 public static function getPages(): array{return ['index'=>CorrectiveFindingResource\Pages\ListCorrectiveFindings::route('/'),'templates'=>CorrectiveFindingResource\Pages\FindingTemplatePage::route('/templates'),'bulk'=>CorrectiveFindingResource\Pages\BulkFindingPage::route('/bulk-planning'),'approval'=>CorrectiveFindingResource\Pages\BulkApprovalPage::route('/bulk-approval'),'workOrders'=>CorrectiveFindingResource\Pages\WorkOrdersPage::route('/work-orders'),'analytics'=>CorrectiveFindingResource\Pages\FindingAnalyticsPage::route('/analytics'),'detail'=>CorrectiveFindingResource\Pages\FindingDetailPage::route('/{record}/detail')];}
}
