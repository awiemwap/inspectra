<?php
namespace App\Filament\Tenant\Pages;
use App\Support\Ui\UserPreferences;
final class PreferencePolicy extends MyPreferences {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static ?int $navigationSort = 30;
    protected static string|\UnitEnum|null $navigationGroup = 'workspace';
 protected static ?string $slug='preference-policy';
 protected string $view='inspectra.preference-policy';
 protected function kind(): string{return 'policy';}
 public static function canAccess(): bool {try{app(UserPreferences::class)->read('policy');return true;}catch(\Illuminate\Auth\Access\AuthorizationException|\Symfony\Component\HttpKernel\Exception\HttpException $e){return false;}}
 public static function getNavigationLabel(): string{return __('inspectra-preferences.policy');}
 protected function loadPreferences(): void {parent::loadPreferences();$this->draft=['allowed'=>app(UserPreferences::class)->allowed()];}
 public function discard(): void {$this->guard();$this->loadPreferences();}
 protected function payload(): array{if(array_keys($this->draft)!==['allowed']||!is_array($this->draft['allowed'])||!array_is_list($this->draft['allowed'])||count($this->draft['allowed'])>4)$this->invalidDraft();return $this->draft;}
 public function resetPreferences(): void {$this->guard();abort(403);}
 protected function getViewData(): array {$this->guard();$s=app(UserPreferences::class);return ['allowed'=>$s->platformAllowed(),'events'=>$s->history('policy')];}
}
