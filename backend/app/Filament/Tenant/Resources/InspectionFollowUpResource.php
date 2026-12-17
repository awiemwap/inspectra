<?php
namespace App\Filament\Tenant\Resources;
use App\Models\CorrectiveFinding;
use App\Services\InspectionFollowUp;
use Filament\Actions\{Action,ActionGroup};
use Filament\Forms\Components\{Select,Textarea};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\{Builder,Model};

final class InspectionFollowUpResource extends Resource {
    protected static ?string $model=CorrectiveFinding::class;
    protected static bool $isScopedToTenant=false;
    protected static ?string $slug='inspection-follow-ups';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-clipboard-document-check';
    protected static string|\UnitEnum|null $navigationGroup='inspections';
    protected static ?int $navigationSort=80;
    public static function getNavigationLabel(): string {return __('followup.title');}
    public static function getModelLabel(): string {return __('followup.anomaly');}
    public static function getPluralModelLabel(): string {return __('followup.title');}
    public static function canViewAny(): bool {return app(InspectionFollowUp::class)->canRead();}
    public static function canAccess(): bool {return static::canViewAny();}
    public static function canView(Model $record): bool {return static::canViewAny()&&static::getEloquentQuery()->where('corrective_findings.id',$record->id)->exists();}
    public static function canCreate(): bool {return false;}
    public static function canEdit(Model $record): bool {return false;}
    public static function canDelete(Model $record): bool {return false;}
    public static function canDeleteAny(): bool {return false;}
    public static function getEloquentQuery(): Builder {return app(InspectionFollowUp::class)->query();}
    public static function table(Table $table): Table {
        return $table->columns([
            TextColumn::make('asset_code')->label(__('followup.code'))->searchable(query:fn(Builder $query,string $search)=>$query->where('a.code','like','%'.$search.'%')),
            TextColumn::make('asset_name')->label(__('followup.asset'))->searchable(query:fn(Builder $query,string $search)=>$query->where('a.name','like','%'.$search.'%'))->wrap(),
            TextColumn::make('question')->label(__('followup.question'))->state(fn(CorrectiveFinding $record)=>json_decode($record->source_detail,true)['label']??'—')->wrap(),
            TextColumn::make('actual')->label(__('followup.original_result'))->state(fn(CorrectiveFinding $record)=>json_decode($record->source_detail,true)['actual']??'—')->wrap(),
            TextColumn::make('status')->label(__('followup.status'))->badge()->formatStateUsing(fn($state)=>$state==='closed'?__('followup.closed'):__('followup.open'))->color(fn($state)=>$state==='closed'?'success':'warning'),
            TextColumn::make('opened_at')->label(__('followup.opened'))->formatStateUsing(fn($state)=>\App\Support\Ui\LocaleFormat::timestamp($state)),
            TextColumn::make('resolution_method')->label(__('followup.method'))->formatStateUsing(fn($state)=>match($state){'manual'=>__('followup.manual'),'reinspection'=>__('followup.reinspection'),default=>'—'}),
            TextColumn::make('resolution_note')->label(__('followup.note'))->wrap()->limit(100)->tooltip(fn(CorrectiveFinding $record)=>$record->resolution_note),
            TextColumn::make('resolved_at')->label(__('followup.resolved'))->placeholder('—'),
        ])->defaultSort('corrective_findings.opened_at','desc')->filters([
            SelectFilter::make('status')->label(__('followup.status'))->options(['open'=>__('followup.open'),'closed'=>__('followup.closed')])
                ->query(fn(Builder $q,array $data)=>$q->when($data['value']??null,fn($query,$value)=>$query->where('corrective_findings.status',$value))),
        ])->recordActions([ActionGroup::make([
            Action::make('history')->label(__('followup.history'))->icon('heroicon-o-clock')->url(fn(CorrectiveFinding $record)=>InspectionTaskResource::getUrl('result',['record'=>$record->task_id])),
            Action::make('repair')->label(__('followup.repair'))->icon('heroicon-o-wrench-screwdriver')
                ->visible(fn(CorrectiveFinding $record)=>$record->status==='open'&&app(InspectionFollowUp::class)->canRepair())
                ->schema([Textarea::make('note')->label(__('followup.note'))->helperText(__('followup.manual_hint'))->required()->maxLength(2000)])
                ->action(function(CorrectiveFinding $record,array $data){app(InspectionFollowUp::class)->markRepaired($record->id,$data['note']);Notification::make()->success()->title(__('followup.saved'))->send();}),
            Action::make('reinspect')->label(__('followup.request'))->icon('heroicon-o-arrow-path')
                ->visible(fn(CorrectiveFinding $record)=>$record->status==='open'&&app(InspectionFollowUp::class)->canRequest()&&app(InspectionFollowUp::class)->data($record,true)['can_reinspect'])
                ->schema([Select::make('inspector_id')->label(__('followup.inspector'))->options(fn()=>app(InspectionFollowUp::class)->inspectors())->searchable()->required(),
                    Textarea::make('note')->label(__('followup.note'))->helperText(__('followup.recheck_hint'))->required()->maxLength(2000)])
                ->action(function(CorrectiveFinding $record,array $data){app(InspectionFollowUp::class)->requestReinspection($record->id,(int)$data['inspector_id'],$data['note']);Notification::make()->success()->title(__('followup.assigned'))->send();}),
            Action::make('viewRecheck')->label(__('followup.view_recheck'))->icon('heroicon-o-clipboard-document-list')
                ->visible(fn(CorrectiveFinding $record)=>app(InspectionFollowUp::class)->canRequest()&&app(InspectionFollowUp::class)->data($record,true)['recheck_task_id']!==null)
                ->modalHeading(__('followup.view_recheck'))->modalSubmitAction(false)->modalCancelActionLabel(__('followup.close_dialog'))
                ->modalDescription(function(CorrectiveFinding $record){$d=app(InspectionFollowUp::class)->data($record,true);return __('followup.recheck_status').': '.$d['recheck_status'].' · '.$d['recheck_task_id'];}),
        ])]);
    }
    public static function getPages(): array {return ['index'=>InspectionFollowUpResource\Pages\ListInspectionFollowUps::route('/')];}
}
