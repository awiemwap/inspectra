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
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static ?int $navigationSort = 10;
 protected static ?string $model=CorrectiveFinding::class;
 protected static bool $isScopedToTenant=false;
 protected static string|\UnitEnum|null $navigationGroup='findings';
 protected static ?string $navigationLabel='Finding Registry';
 public static function getNavigationGroup(): string|\UnitEnum|null{return 'findings';}
 public static function getNavigationLabel(): string{return __('findings.finding_registry');}
 public static function getModelLabel(): string{return __('work-orders.finding');}
 public static function getPluralModelLabel(): string{return __('findings.finding_registry');}
 public static function canAccess(): bool{return static::canViewAny();}
 public static function canViewAny(): bool{return \App\Services\LegacyInspectionModules::available()&&app(TenantPermissions::class)->allows('templates.view');}
 public static function canView(Model $record): bool{return static::canViewAny()&&static::getEloquentQuery()->where('corrective_findings.id',$record->id)->exists();}
 public static function canCreate(): bool{return false;}
 public static function canEdit(Model $record): bool{return false;}
 public static function canDelete(Model $record): bool{return false;}
 public static function canDeleteAny(): bool{return false;}
 public static function getEloquentQuery(): Builder{\App\Services\LegacyInspectionModules::guard();return app(CorrectiveFindingRegistry::class)->query();}
 public static function table(Table $table): Table{return $table->columns([
 TextColumn::make('asset_code')->label(__('findings.asset_code'))->searchable(query:fn(Builder $query,string $search)=>$query->where('a.code','like','%'.$search.'%')),
 TextColumn::make('asset_name')->label(__('findings.asset_name'))->searchable(query:fn(Builder $query,string $search)=>$query->where('a.name','like','%'.$search.'%')),
 TextColumn::make('area_name')->label(__('findings.area')),
 TextColumn::make('question')->label(__('findings.question'))->state(fn(CorrectiveFinding $record)=>json_decode($record->source_detail,true)['label']??'—'),
 TextColumn::make('status')->label(__('findings.status'))->formatStateUsing(fn($state)=>\App\Support\Ui\FindingLabels::state($state))->badge(),TextColumn::make('severity')->label(__('findings.severity'))->formatStateUsing(fn($state)=>\App\Support\Ui\FindingLabels::state($state))->badge(),TextColumn::make('opened_at')->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::timestamp($state))->label(__('findings.opened_utc'))
 ])->defaultSort('corrective_findings.opened_at','desc')->filters([
 SelectFilter::make('status')->options(['open'=> __('findings.open'),'closed'=> __('findings.closed')])->query(fn(Builder $query,array $data)=>$query->when($data['value']??null,fn($q,$v)=>$q->where('corrective_findings.status',$v))),
 SelectFilter::make('severity')->options(['unclassified'=> __('findings.unclassified'),'low'=> __('findings.low'),'medium'=> __('findings.medium'),'high'=> __('findings.high'),'critical'=> __('findings.critical')])->query(fn(Builder $query,array $data)=>$query->when($data['value']??null,fn($q,$v)=>$q->where('corrective_findings.severity',$v)))
 ])->recordActions([Action::make('detail')->label(__('findings.finding_detail'))->url(fn(CorrectiveFinding $record)=>static::getUrl('detail',['record'=>$record->id]))])->toolbarActions([
 BulkAction::make('bulkPlanning')->label(__('findings.bulk_risk_action_planning'))->visible(fn()=>app(TenantPermissions::class)->allows('inspections.verify'))->action(function(Collection $records, $livewire){
 $ids=$records->modelKeys(); app(\App\Services\BulkFindingPlanning::class)->preview($ids);
 $livewire->redirect(static::getUrl('bulk',['ids'=>implode(',',$ids)]));
 }),BulkAction::make('bulkApproval')->label(__('findings.bulk_approval_grouping'))->visible(fn()=>app(TenantPermissions::class)->allows('inspections.verify'))->action(function(Collection $records,$livewire){
 $ids=$records->modelKeys();app(\App\Services\BulkFindingApproval::class)->preview($ids);$livewire->redirect(static::getUrl('approval',['ids'=>implode(',',$ids)]));
 }),BulkAction::make('workOrder')->label(__('findings.create_grouped_work_order'))->visible(fn()=>app(TenantPermissions::class)->allows('inspections.verify'))->action(function(Collection $records,$livewire){$ids=$records->modelKeys();app(\App\Services\GroupedWorkOrders::class)->preview($ids);$livewire->redirect(static::getUrl('workOrders',['ids'=>implode(',',$ids)]));})]);}
 public static function getPages(): array{return ['index'=>CorrectiveFindingResource\Pages\ListCorrectiveFindings::route('/'),'templates'=>CorrectiveFindingResource\Pages\FindingTemplatePage::route('/templates'),'bulk'=>CorrectiveFindingResource\Pages\BulkFindingPage::route('/bulk-planning'),'approval'=>CorrectiveFindingResource\Pages\BulkApprovalPage::route('/bulk-approval'),'workOrders'=>CorrectiveFindingResource\Pages\WorkOrdersPage::route('/work-orders'),'analytics'=>CorrectiveFindingResource\Pages\FindingAnalyticsPage::route('/analytics'),'detail'=>CorrectiveFindingResource\Pages\FindingDetailPage::route('/{record}/detail')];}
}
