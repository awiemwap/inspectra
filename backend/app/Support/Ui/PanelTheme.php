<?php
namespace App\Support\Ui;

use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Enums\ThemeMode;

final class PanelTheme
{
    public static function apply(Panel $panel): Panel
    {
        $theme = app(ThemeResolver::class)->platform(false);
        $panel->bootUsing(function (Panel $panel): void {
            $resolved = app(ThemeResolver::class)->platform();
            self::configure($panel, $resolved);
            \Filament\Support\Facades\FilamentColor::register(['primary'=>Color::hex($resolved['tokens']['primary'])]);
        });
        self::configure($panel, $theme);
        return $panel->renderHook(\Filament\View\PanelsRenderHook::BODY_START,
            fn () => view('inspectra.theme-marker', ['classes'=>ThemeAttributes::classes(app(ThemeResolver::class)->platform())]));
    }
    private static function configure(Panel $panel, array $theme): Panel
    {
        return $panel->colors(['primary'=>Color::hex($theme['tokens']['primary'])])
            ->topNavigation($theme['layout'] === 'top')
            ->darkMode(true)
            ->defaultThemeMode(match ($theme['appearance']) {
                'light'=>ThemeMode::Light, 'dark'=>ThemeMode::Dark, default=>ThemeMode::System,
            });
    }
}
