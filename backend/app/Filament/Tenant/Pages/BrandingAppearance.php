<?php
namespace App\Filament\Tenant\Pages;
use App\Models\{TenantMembership,User};
use App\Tenancy\TenantContext;
use App\Support\Ui\{TenantBrandingSettings,TenantBrandingAssets,ThemeResolver,ThemeRegistry,PlatformThemeSettings};
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
final class BrandingAppearance extends Page {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'workspace';
 use WithFileUploads;
 protected string $view='inspectra.branding-appearance';
 protected static ?string $slug='branding-appearance';
 #[Locked] public string $tenantId='';
 #[Locked] public int $revision=0;
 #[Locked] public array $saved=[];
 #[Locked] public array $assetRevisions=[];
 public array $draft=[];
 public array $overrides=[];
 public string $device='desktop';
 public $logoUpload=null;
 public $faviconUpload=null;
 public static function canAccess(): bool {
  try{$id=app(TenantContext::class)->id();}catch(\Illuminate\Auth\Access\AuthorizationException){return false;}
  $user=auth()->user();return $user instanceof User && TenantMembership::query()->where('tenant_id',$id)->where('user_id',$user->id)->where('status','active')->where('role','owner')->exists();
 }
 public static function getNavigationLabel(): string{return __('inspectra-ui.brand_page');}
 public function getTitle(): string{return __('inspectra-ui.brand_page');}
 private function guard(): void {abort_unless(static::canAccess() && app(TenantContext::class)->id()===$this->tenantId,403);}
 public function mount(): void {abort_unless(static::canAccess(),403);$this->tenantId=app(TenantContext::class)->id();$this->loadSettings();foreach(['logo','favicon'] as $k)$this->refreshAsset($k);}
 private function loadSettings(): void {$this->guard();$s=app(TenantBrandingSettings::class)->read();$this->revision=$s['revision'];$this->saved=$s['settings'];$this->restore();}
 private function restore(): void {$this->draft=array_merge(array_intersect_key(app(ThemeResolver::class)->platform(),PlatformThemeSettings::FIELDS),['brand_name'=>'INSPECTRA','tagline'=>'','primary_color'=>'#1d4ed8','hide_powered_by'=>false],$this->saved);$this->overrides=array_fill_keys(array_keys($this->saved),true);}
 private function payload(): array {$out=[];foreach(app(TenantBrandingSettings::class)->allowed() as $k)if(($this->overrides[$k]??false)===true)$out[$k]=$this->draft[$k]??null;ksort($out);return $out;}
 public function discard(): void {$this->guard();$this->restore();}
 public function saveSettings(): void {$this->guard();app(TenantBrandingSettings::class)->save($this->payload(),$this->revision);$this->loadSettings();$this->notice();$this->refreshPresentation();}
 public function resetSettings(): void {$this->guard();app(TenantBrandingSettings::class)->reset($this->revision);$this->loadSettings();$this->notice();$this->refreshPresentation();}
 private function refreshPresentation(): void { $this->redirect(static::getUrl(), navigate:false); }
 public function refreshBranding(): void {$this->guard();$this->refreshPresentation();}
 private function notice(): void {\Filament\Notifications\Notification::make()->title(__('inspectra-ui.theme_saved'))->success()->send();}
 private function refreshAsset(string $kind): void {$this->assetRevisions[$kind]=app(TenantBrandingAssets::class)->read($kind)['revision'];}
 public function uploadAsset(string $kind): void {$this->guard();abort_unless(in_array($kind,['logo','favicon'],true),404);$prop=$kind.'Upload';$this->validate([$prop=>'required|file|max:'.($kind==='logo'?2048:512)]);$file=$this->$prop;abort_unless($file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile,422);$bytes=$file->get();abort_unless(is_string($bytes),422);app(TenantBrandingAssets::class)->upload($kind,$bytes,$this->assetRevisions[$kind]);$this->$prop=null;$this->refreshAsset($kind);$this->notice();if($this->payload()===$this->saved)$this->refreshPresentation();}
 public function removeAsset(string $kind): void {$this->guard();abort_unless(in_array($kind,['logo','favicon'],true),404);app(TenantBrandingAssets::class)->remove($kind,$this->assetRevisions[$kind]);$this->refreshAsset($kind);$this->notice();if($this->payload()===$this->saved)$this->refreshPresentation();}
 protected function getViewData(): array {$this->guard();$s=app(TenantBrandingSettings::class);$a=app(TenantBrandingAssets::class);$p=$this->payload();$preview=app(ThemeResolver::class)->resolve(app(ThemeResolver::class)->platform(),$p);$color=is_string($p['primary_color']??null)?$p['primary_color']:'';$ratio=TenantBrandingSettings::contrast($color);$assets=[];foreach(['logo','favicon'] as $k)$assets[$k]=['snapshot'=>$a->read($k),'allowed'=>$a->allowed($k),'history'=>$a->history($k),'url'=>route('inspectra.branding.asset',['tenant'=>$this->tenantId,'kind'=>$k,'v'=>$this->assetRevisions[$k]])];return ['allowed'=>$s->allowed(),'preview'=>$preview,'primary'=>$ratio>=4.5?$color:$preview['tokens']['primary'],'ratio'=>$ratio,'brand'=>is_string($p['brand_name']??null)?mb_substr($p['brand_name'],0,80):'INSPECTRA','tagline'=>is_string($p['tagline']??null)?mb_substr($p['tagline'],0,160):'','hide'=>($p['hide_powered_by']??false)===true,'dirty'=>$p!==$this->saved,'assets'=>$assets,'events'=>$s->history(),'presets'=>app(ThemeRegistry::class)->options()];}
}
