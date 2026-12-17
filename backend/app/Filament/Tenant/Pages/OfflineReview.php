<?php
namespace App\Filament\Tenant\Pages;
use App\Services\Field\OfflineReports;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\DB;

final class OfflineReview extends Page {
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-cloud-arrow-up';
    protected static string|\UnitEnum|null $navigationGroup='monitoring';
    protected static ?int $navigationSort=6;
    protected static ?string $slug='offline-review';
    protected string $view='inspectra.offline-review';
    #[Locked] public string $subject='';
    #[Locked] public ?string $selected=null;
    public string $note='';
    public static function canAccess(): bool{return app(OfflineReports::class)->canReview();}
    public function getTitle(): string{return __('offline.title');}
    public static function getNavigationLabel(): string{return __('offline.title');}
    private function identity(): string{return auth()->id().':'.app(TenantContext::class)->id();}
    public function mount(): void{abort_unless(self::canAccess(),403);$this->subject=$this->identity();}
    public function hydrate(): void{abort_unless(self::canAccess()&&$this->subject===$this->identity(),403);}
    private function rows(){return DB::table('offline_field_reports')->where('offline_field_reports.tenant_id',app(TenantContext::class)->id())->whereNotNull('received_at');}
    public function open(string $id): void{$this->hydrate();abort_unless($this->rows()->where('offline_field_reports.id',$id)->exists(),404);$this->selected=$id;$this->note='';}
    public function close(): void{$this->hydrate();$this->selected=null;$this->note='';}
    public function decide(string $decision): void{
        $this->hydrate();abort_unless($this->selected!==null,422);
        $this->validate(['note'=>'required|string|min:3|max:1000']);
        app(OfflineReports::class)->review($this->selected,$decision,$this->note);
        $this->note='';Notification::make()->title(__('offline.saved'))->success()->send();
    }
    protected function getViewData(): array {
        $this->hydrate();
        $pending=$this->rows()->where('status','pending_review')->count();
        $rows=$this->rows()->join('users','users.id','=','offline_field_reports.user_id')
            ->orderByRaw("CASE WHEN offline_field_reports.status = 'pending_review' THEN 0 ELSE 1 END")->orderByDesc('received_at')->limit(100)
            ->get(['offline_field_reports.id','offline_field_reports.kind','offline_field_reports.status','offline_field_reports.received_at','users.name']);
        $selectedReport=$this->selected?$this->rows()->where('offline_field_reports.id',$this->selected)->first():null;
        $report=$selectedReport?json_decode($selectedReport->report,true,64,JSON_THROW_ON_ERROR):null;
        return compact('rows','selectedReport','report','pending');
    }
}
