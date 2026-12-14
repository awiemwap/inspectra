<?php
namespace App\Filament\Pages;
use App\Support\Ui\{PlatformThemeSettings,ThemeResolver,ThemeRegistry};
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
final class AppearanceThemes extends Page {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'platform';
 protected string $view='inspectra.appearance-themes';
 protected static ?string $slug='appearance-themes';
 #[Locked] public int $revision=0;
 #[Locked] public array $saved=[];
 public array $draft=[];
 public string $device='desktop';
 public static function canAccess(): bool {return PlatformThemeSettings::authorized();}
 public static function getNavigationLabel(): string {return __('inspectra-ui.theme_management');}
 public function getTitle(): string {return __('inspectra-ui.theme_management');}
 public function mount(): void {abort_unless(static::canAccess(),403);$snapshot=app(PlatformThemeSettings::class)->read();$this->revision=$snapshot['revision'];$this->saved=array_intersect_key(app(ThemeResolver::class)->platformFromSettings($snapshot['settings']),PlatformThemeSettings::FIELDS);$this->draft=$this->saved;}
 public function resetDraft(): void {abort_unless(static::canAccess(),403);$this->draft=['theme'=>'corporate','layout'=>'sidebar','appearance'=>'system','density'=>'standard'];}
 public function discard(): void {abort_unless(static::canAccess(),403);$this->draft=$this->saved;}
 public function applyTheme(): void {app(PlatformThemeSettings::class)->save($this->draft,$this->revision);\Filament\Notifications\Notification::make()->title(__('inspectra-ui.theme_saved'))->success()->send();$this->redirect(static::getUrl());}
 protected function getViewData(): array {abort_unless(static::canAccess(),403);return ['preview'=>app(ThemeResolver::class)->resolve($this->draft),'presets'=>app(ThemeRegistry::class)->options(),'events'=>app(PlatformThemeSettings::class)->history()];}
}
