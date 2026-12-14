<?php
namespace App\Filament\Tenant\Pages;
use App\Support\Ui\{UserPreferences,PlatformThemeSettings,TenantBrandingSettings,ThemeRegistry};
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
class MyPreferences extends Page {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'preferences';
 protected string $view='inspectra.my-preferences';
 protected static ?string $slug='my-preferences';
 #[Locked] public string $subject='';
 #[Locked] public array $saved=[];
 #[Locked] public int $revision=0;
 public array $draft=[];
 public string $device='desktop';
 protected function kind(): string {return 'tenant';}
 public static function canAccess(): bool {try {app(UserPreferences::class)->read('tenant');return true;}catch(\Illuminate\Auth\Access\AuthorizationException|\Symfony\Component\HttpKernel\Exception\HttpException $e){return false;}}
 public static function getNavigationLabel(): string{return __('inspectra-preferences.my_preferences');}
 public function getTitle(): string{return static::getNavigationLabel();}
 protected function identity(): string{return auth()->id().':'.app(TenantContext::class)->id();}
 protected function guard(): void {abort_unless(static::canAccess() && $this->subject===$this->identity(),403);}
 public function mount(): void {abort_unless(static::canAccess(),403);$this->subject=$this->identity();$this->loadPreferences();}
 protected function loadPreferences(): void {$this->guard();$s=app(UserPreferences::class)->read($this->kind());$this->revision=$s['revision'];$this->saved=$s['settings'];$this->restoreDraft();}
 protected function payload(): array {
  if(count($this->draft)>4) $this->invalidDraft();
  foreach($this->draft as $key=>$value) if(!is_string($key)||!is_string($value)||strlen($value)>32) $this->invalidDraft();
  $out=array_filter($this->draft,fn($v)=>$v!=='');ksort($out);return $out;
 }
 protected function invalidDraft(): never {throw \Illuminate\Validation\ValidationException::withMessages(['preferences'=>__('inspectra-preferences.invalid')]);}
 public function hydrate(): void {$this->guard();}
 protected function restoreDraft(): void {$this->draft=$this->saved;if($this->kind()==='tenant')$this->draft=array_intersect_key($this->draft,array_flip(app(UserPreferences::class)->allowed()));if($this->kind()==='global' && config('inspectra-preferences.allow_language')!==true)$this->draft=[];}
 public function discard(): void {$this->guard();$this->loadPreferences();}
 public function savePreferences(): void {$this->guard();app(UserPreferences::class)->save($this->kind(),$this->payload(),$this->revision);$this->redirect(static::getUrl(),navigate:false);}
 public function resetPreferences(): void {$this->guard();app(UserPreferences::class)->reset($this->kind(),$this->revision);$this->redirect(static::getUrl(),navigate:false);}
 protected function getViewData(): array {$this->guard();$s=app(UserPreferences::class);$allowed=$s->allowed();$preview=$s->previewTheme(array_intersect_key($this->draft,array_flip($allowed)));return ['fields'=>PlatformThemeSettings::FIELDS,'allowed'=>$allowed,'preview'=>$preview,'brand'=>app(TenantBrandingSettings::class)->resolved()['branding']['brand_name']??'INSPECTRA','events'=>$s->history($this->kind()),'dirty'=>$this->draft!==$this->saved,'global'=>false];}
}
