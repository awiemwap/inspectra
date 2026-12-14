<?php
namespace App\Filament\Tenant\Pages;
use App\Models\Asset;
use App\Services\Field\FieldSettings;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\DB;
final class FieldOperations extends Page
{
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-shield-check';
    protected static string|\UnitEnum|null $navigationGroup='monitoring';
    protected static ?int $navigationSort=30;
    protected static ?string $slug='field-operations';
    protected string $view='inspectra.field-operations';
    #[Locked] public string $subject='';
    #[Locked] public int $revision=0;
    #[Locked] public ?string $selectedPatrol=null;
    public array $draft=[];
    public static function canAccess(): bool{return app(FieldSettings::class)->manager();}
    public static function getNavigationLabel(): string{return __('field.title');}
    public function getTitle(): string{return static::getNavigationLabel();}
    private function identity(): string{return auth()->id().':'.app(TenantContext::class)->id();}
    public function mount(): void {abort_unless(self::canAccess(),403);$this->subject=$this->identity();$this->reload();}
    public function hydrate(): void {abort_unless(self::canAccess()&&$this->subject===$this->identity(),403);}
    public function reload(): void {
        $this->hydrate();$this->draft=app(FieldSettings::class)->read(FieldSettings::tenant());
        $this->revision=$this->draft['revision'];unset($this->draft['revision']);
    }
    public function addCheckpoint(): void {
        $this->hydrate();if(is_array($this->draft['checkpoints']??null)&&count($this->draft['checkpoints'])<30)$this->draft['checkpoints'][]='';
    }
    public function removeCheckpoint(int $i): void {
        $this->hydrate();if(isset($this->draft['checkpoints'][$i])){unset($this->draft['checkpoints'][$i]);$this->draft['checkpoints']=array_values($this->draft['checkpoints']);}
    }
    public function save(): void {
        $this->hydrate();app(FieldSettings::class)->save($this->draft,$this->revision);$this->reload();
        Notification::make()->title(__('field.saved'))->success()->send();
    }
    private function permittedHistory(): bool {return app(FieldSettings::class)->patrolAccess(app(\App\Services\Saas\SubscriptionPolicy::class)->forCurrentTenant(),'read');}
    public function openPatrol(string $id): void {
        $this->hydrate();abort_unless($this->permittedHistory(),403);abort_unless(DB::table('safety_patrols')->where('tenant_id',FieldSettings::tenant())->where('id',$id)->exists(),404);$this->selectedPatrol=$id;
    }
    public function closePatrol(): void {$this->hydrate();$this->selectedPatrol=null;}
    protected function getViewData(): array {
        $this->hydrate();$tenant=FieldSettings::tenant();
        if(!$this->permittedHistory())return ['assets'=>collect(),'patrols'=>collect(),'checks'=>collect()];
        $assets=Asset::query()->where('is_active',true)->whereExists(fn($q)=>$q->selectRaw('1')->from('asset_qr_identities as qr')->whereColumn('qr.tenant_id','assets.tenant_id')->whereColumn('qr.asset_id','assets.id')->whereNull('qr.revoked_at'))
            ->orderBy('code')->limit(1000)->get(['id','code','name']);
        $patrols=DB::table('safety_patrols as p')->join('users as u','u.id','=','p.user_id')->where('p.tenant_id',$tenant)->orderByDesc('p.id')->limit(50)->get(['p.id','p.status','p.started_at','p.deadline_at','p.finished_at','p.position','u.name']);
        $checks=$this->selectedPatrol===null?collect():DB::table('safety_patrol_checks as c')->join('assets as a',fn($j)=>$j->on('a.tenant_id','=','c.tenant_id')->on('a.id','=','c.asset_id'))->where('c.tenant_id',$tenant)->where('c.patrol_id',$this->selectedPatrol)->orderBy('c.position')
            ->get(['c.position','c.received_at','c.distance_meters','c.accuracy_meters','c.photo_data','c.photo_hash','c.photo_deleted_at','a.code','a.name']);
        return compact('assets','patrols','checks');
    }
}
