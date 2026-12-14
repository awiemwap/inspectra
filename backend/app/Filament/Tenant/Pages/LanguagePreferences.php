<?php
namespace App\Filament\Tenant\Pages;
use App\Support\Ui\UserPreferences;
class LanguagePreferences extends MyPreferences {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-language';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'preferences';
 protected static ?string $slug='language-preferences';
 protected function kind(): string{return 'global';}
 public static function getNavigationLabel(): string{return __('inspectra-preferences.language');}
 protected function getViewData(): array {$this->guard();$s=app(UserPreferences::class);return ['fields'=>['locale'=>['en','id']],'allowed'=>config('inspectra-preferences.allow_language')===true?['locale']:[],'events'=>$s->history('global'),'dirty'=>$this->draft!==$this->saved,'global'=>true];}
}
