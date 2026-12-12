<?php
namespace App\Support\Ui;
use Filament\Actions\Action;
use Filament\Facades\Filament;
final class LocaleMenu {
    public static function items(): array {
        return [
            Action::make('inspectraLocaleEn')->label('English')->icon('heroicon-o-language')->action(fn () => self::change('en')),
            Action::make('inspectraLocaleId')->label('Bahasa Indonesia')->icon('heroicon-o-language')->action(fn () => self::change('id')),
        ];
    }
    public static function change(string $locale): \Illuminate\Http\RedirectResponse {
        $registry = app(LocaleRegistry::class);
        abort_unless($registry->supports($locale), 422);
        $user = Filament::auth()->user();
        abort_unless($user instanceof \App\Models\User && (string) auth()->id() === (string) $user->getKey() && request()->hasSession(), 403);
        abort_unless(config('inspectra-preferences.allow_language') === true, 403);
        $preferences = app(UserPreferences::class);
        $preferences->save('global', ['locale'=>$locale], $preferences->read('global')['revision']);
        request()->session()->forget($registry->sessionKey((string) $user->getAuthIdentifier()));
        return redirect()->to(Filament::getCurrentPanel()->getUrl(Filament::getTenant()));
    }
}
