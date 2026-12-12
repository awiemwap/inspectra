<?php
namespace App\Support\Ui;

use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Enums\ThemeMode;
use Filament\Support\Facades\FilamentColor;
use Filament\View\PanelsRenderHook;

final class PanelTheme
{
    public static function apply(Panel $panel): Panel
    {
        self::configure($panel, app(ThemeResolver::class)->platform(false));
        // Boot precedes tenant identification: always start with platform defaults.
        $panel->bootUsing(function (Panel $panel): void {
            $theme = app(ThemeResolver::class)->platform();
            self::configure($panel, $theme);
            $panel->favicon(asset('inspectra/favicon.png'));
            FilamentColor::register(['primary'=>Color::hex($theme['tokens']['primary'])]);
            if ($panel->getId() === 'app') {
                $panel->brandName('INSPECTRA')->brandLogo(null)->favicon(asset('inspectra/favicon.png'));
            }
        });
        return $panel->renderHook(PanelsRenderHook::BODY_START, function () use ($panel) {
            $p = app(TenantPresentation::class)->forPanel($panel);
            return view('inspectra.theme-marker', ['classes'=>ThemeAttributes::classes($p['theme']), 'presentation'=>$p]);
        })->renderHook(PanelsRenderHook::BODY_END, function () use ($panel) {
            $p = app(TenantPresentation::class)->forPanel($panel);
            return view('inspectra.tenant-attribution', ['presentation'=>$p]);
        });
    }

    /** Invoked after the existing persistent tenant middleware activates context. */
    public static function applyTenant(Panel $panel): void
    {
        if ($panel->getId() !== 'app') return;
        $p = app(TenantPresentation::class)->forPanel($panel);
        self::configure($panel, $p['theme']);
        FilamentColor::register(['primary'=>Color::hex($p['theme']['tokens']['primary'])]);
        $panel->brandName($p['name'])->brandLogo(fn () => view('inspectra.tenant-brand-logo', ['presentation'=>$p]))
            ->favicon($p['favicon'] ?? asset('inspectra/favicon.png'));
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
