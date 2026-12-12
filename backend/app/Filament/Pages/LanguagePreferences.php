<?php
namespace App\Filament\Pages;
use App\Support\Ui\PlatformThemeSettings;
final class LanguagePreferences extends \App\Filament\Tenant\Pages\LanguagePreferences {
 public static function canAccess(): bool{return PlatformThemeSettings::authorized();}
 protected function identity(): string{return auth()->id().':admin';}
}
