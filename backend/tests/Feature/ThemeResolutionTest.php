<?php
namespace Tests\Feature;

use App\Support\Ui\{ThemeRegistry, ThemeResolver, PanelTheme};
use Filament\Panel;
use Filament\Enums\ThemeMode;
use Tests\TestCase;

final class ThemeResolutionTest extends TestCase
{
    public function test_presets_and_bilingual_options(): void
    {
        $registry = app(ThemeRegistry::class);
        foreach (ThemeRegistry::THEMES as $key) {
            $this->assertSame($key, $registry->resolve($key)['key']);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $registry->resolve($key)['primary']);
        }
        $this->assertSame(ThemeRegistry::THEMES, array_keys($registry->options()));
        $this->assertSame('Minimalis Modern', __('inspectra-ui.theme_minimalist', [], 'id'));
    }
    public function test_inheritance_and_user_allowlist(): void
    {
        $r = app(ThemeResolver::class)->resolve(['theme'=>'corporate','layout'=>'top'], ['theme'=>'compact','appearance'=>'dark'], ['theme'=>'professional','appearance'=>'light','density'=>'comfortable'], ['density']);
        $this->assertSame('compact', $r['theme']);
        $this->assertSame('top', $r['layout']);
        $this->assertSame('dark', $r['appearance']);
        $this->assertSame('comfortable', $r['density']);
        $this->assertSame('1.25rem', $r['tokens']['spacing']);
    }
    public function test_invalid_values_and_arbitrary_tokens_are_ignored(): void
    {
        config(['inspectra-ui.default_theme'=>'../../evil']);
        $this->assertSame('corporate', app(ThemeRegistry::class)->resolve()['key']);
        $r = app(ThemeResolver::class)->resolve(['theme'=>'minimalist'], ['theme'=>['bad'],'layout'=>'<script>','primary'=>'red'], ['theme'=>'../../evil','tokens'=>['primary'=>'red']], ['theme','tokens']);
        $this->assertSame('minimalist', $r['theme']);
        $this->assertSame('sidebar', $r['layout']);
        $this->assertSame('#0f766e', $r['tokens']['primary']);
    }
    public function test_resolution_does_not_retain_previous_tenant_settings(): void
    {
        $resolver = app(ThemeResolver::class);
        $this->assertSame('compact', $resolver->resolve([], ['theme'=>'compact'])['theme']);
        $this->assertSame('corporate', $resolver->resolve()['theme']);
        $this->assertSame('professional', $resolver->resolve([], ['theme'=>'professional'])['theme']);
    }
    public function test_filament_platform_configuration(): void
    {
        config(['inspectra-ui.platform'=>['theme'=>'professional','layout'=>'top','appearance'=>'dark']]);
        $panel = PanelTheme::apply(Panel::make()->id('theme-test'));
        $this->assertTrue($panel->hasTopNavigation());
        $this->assertSame(ThemeMode::Dark, $panel->getDefaultThemeMode());
    }
}
