<?php
namespace App\Filament\Tenant\Resources;
use App\Models\InspectionTask;
use App\Services\InspectionTaskAssignment;
use App\Tenancy\TenantPermissions;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\{SelectFilter,Filter};
use Filament\Forms\Components\{Select,DatePicker};
use Filament\Actions\{Action,BulkAction};
use Filament\Notifications\Notification;
use App\Services\BulkInspectionTasks;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\{Builder,Model};
class InspectionTaskResource extends InspectionBaseResource {
 protected static ?string $model=InspectionTask::class;
 public static function canCreate(): bool {return false;}
 public static function canEdit(Model $record): bool {return false;}
 public static function canView(Model $record): bool {return parent::canView($record)&&static::getEloquentQuery()->whereKey($record->getKey())->exists();}
 public static function getEloquentQuery(): Builder {return app(InspectionTaskAssignment::class)->visible(parent::getEloquentQuery());}
 public static function table(Table $table): Table {return $table->columns([
 TextColumn::make('source')->badge(),TextColumn::make('priority')->badge(),TextColumn::make('schedule.code')->placeholder('Ad-hoc')->searchable(),TextColumn::make('asset.code')->searchable(),TextColumn::make('asset.name')->searchable(),TextColumn::make('version.version')->label('Version'),TextColumn::make('inspector.name')->placeholder('Unassigned'),TextColumn::make('due_at')->dateTime('d M Y H:i')->timezone('UTC')->label('Due (UTC)')->sortable(),TextColumn::make('status')->badge(),TextColumn::make('deadline')->state(fn(InspectionTask $record)=>$record->status==='pending'&&$record->due_at->isPast()?'Overdue':'—')->color('danger')
 ])->defaultSort('due_at')->filters([
 SelectFilter::make('status')->options(['pending'=>'Pending','cancelled'=>'Cancelled']),
 Filter::make('mine')->label('My tasks')->query(fn(Builder $query)=>$query->where('assigned_user_id',auth()->id())),
 Filter::make('overdue')->query(fn(Builder $query)=>$query->where('status','pending')->where('due_at','<',now('UTC'))),
 Filter::make('period')->schema([DatePicker::make('from'),DatePicker::make('until')])->query(fn(Builder $query,array $data)=>$query->when($data['from']??null,fn($q,$d)=>$q->whereDate('due_at','>=',$d))->when($data['until']??null,fn($q,$d)=>$q->whereDate('due_at','<=',$d))),
 SelectFilter::make('assigned_user_id')->label('Inspector')->options(fn()=>app(TenantPermissions::class)->allows('schedules.manage')?app(InspectionTaskAssignment::class)->options():[])->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))
 ])->recordActions([Action::make('editDetails')->label('Edit details')->visible(fn(InspectionTask $record)=>$record->status==='pending'&&app(TenantPermissions::class)->allows('schedules.manage'))->schema(static::metadataFields())->fillForm(fn(InspectionTask $record)=>['priority'=>$record->priority,'instructions'=>$record->instructions])->action(fn(InspectionTask $record,array $data)=>app(\App\Services\ManualInspectionTasks::class)->edit($record->id,$data)),Action::make('cancelTask')->label('Cancel task')->color('danger')->visible(fn(InspectionTask $record)=>$record->status==='pending'&&app(TenantPermissions::class)->allows('schedules.manage'))->requiresConfirmation()->schema([\Filament\Forms\Components\Textarea::make('reason')->required()->maxLength(1000)])->action(fn(InspectionTask $record,array $data)=>app(\App\Services\ManualInspectionTasks::class)->cancel($record->id,$data['reason'])),Action::make('assign')->label('Assign inspector')->visible(fn(InspectionTask $record)=>$record->status==='pending'&&app(TenantPermissions::class)->allows('schedules.manage'))->schema([Select::make('assigned_user_id')->label('Inspector')->options(fn()=>app(InspectionTaskAssignment::class)->options())->searchable()])->fillForm(fn(InspectionTask $record)=>['assigned_user_id'=>$record->assigned_user_id])->action(fn(InspectionTask $record,array $data)=>app(InspectionTaskAssignment::class)->assign($record->id,isset($data['assigned_user_id'])?(int)$data['assigned_user_id']:null))])->toolbarActions([
 BulkAction::make('autoDistribute')->label('Automatic distribution')->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))->schema([Select::make('users')->label('Inspectors')->multiple()->searchable()->required()->options(fn()=>app(InspectionTaskAssignment::class)->options()),Select::make('strategy')->options(['equal'=>'Equal distribution','workload'=>'Existing workload','location'=>'Group by area'])->default('equal')->required()])->requiresConfirmation()->action(function(Collection $records,array $data){try{$counts=app(\App\Services\AutomaticInspectionAssignment::class)->distribute($records->modelKeys(),$data['users'],$data['strategy']);$names=app(InspectionTaskAssignment::class)->options();$lines=[];foreach($counts as $id=>$n)$lines[]=($names[$id]??$id).': '.$n;Notification::make()->title('Assigned: '.array_sum($counts).' tasks')->body(implode(' | ',$lines))->success()->send();}catch(\Illuminate\Validation\ValidationException $e){Notification::make()->title('Distribution rejected')->body(implode(' | ',array_merge(...array_values($e->errors()))))->danger()->send();}})->deselectRecordsAfterCompletion(),
 BulkAction::make('bulkAssign')->label('Bulk assign / reassign')->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))->schema([Select::make('assigned_user_id')->label('Inspector')->options(fn()=>app(InspectionTaskAssignment::class)->options())->searchable()->required()])->requiresConfirmation()->action(function(Collection $records,array $data){$n=app(BulkInspectionTasks::class)->assign($records->modelKeys(),(int)$data['assigned_user_id']);Notification::make()->title("Assigned: $n tasks")->success()->send();})->deselectRecordsAfterCompletion(),
 BulkAction::make('bulkUnassign')->label('Bulk unassign')->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))->requiresConfirmation()->action(function(Collection $records){$n=app(BulkInspectionTasks::class)->assign($records->modelKeys(),null);Notification::make()->title("Unassigned: $n tasks")->success()->send();})->deselectRecordsAfterCompletion(),
 BulkAction::make('bulkCancel')->label('Bulk cancel')->color('danger')->visible(fn()=>app(TenantPermissions::class)->allows('schedules.manage'))->requiresConfirmation()->schema([\Filament\Forms\Components\Textarea::make('reason')->required()->maxLength(1000)])->action(function(Collection $records,array $data){$n=app(BulkInspectionTasks::class)->cancel($records->modelKeys(),$data['reason']);Notification::make()->title("Cancelled: $n tasks")->success()->send();})->deselectRecordsAfterCompletion()
 ]);}
 public static function metadataFields(): array {return [Select::make('priority')->options(['low'=>'Low','normal'=>'Normal','high'=>'High','urgent'=>'Urgent'])->default('normal')->required(),\Filament\Forms\Components\Textarea::make('instructions')->maxLength(2000)];}
 public static function getPages(): array {return ['index'=>InspectionTaskResource\Pages\ListInspectionTasks::route('/'),'calendar'=>InspectionTaskResource\Pages\InspectionCalendar::route('/calendar')];}
}
