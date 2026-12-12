<?php
namespace Tests\Feature;

use App\Support\Ui\{ThemeAttributes,ThemeResolver,ThemeRegistry};
use Tests\TestCase;

final class ThemeLayoutTest extends TestCase
{
    public function test_marker_classes_are_allowlisted(): void
    {
        $this->assertSame(['inspectra-theme-corporate','inspectra-layout-sidebar','inspectra-density-standard','inspectra-appearance-system'], ThemeAttributes::classes(['theme'=>'<script>','layout'=>[], 'density'=>'evil','appearance'=>null]));
    }
    public function test_all_presets_and_densities_have_styles(): void
    {
        $css = file_get_contents(resource_path('css/inspectra/design-tokens.css'));
        foreach (ThemeRegistry::THEMES as $theme) {
            $resolved = app(ThemeResolver::class)->resolve(['theme'=>$theme]);
            $this->assertContains('inspectra-theme-'.$theme, ThemeAttributes::classes($resolved));
            $this->assertStringContainsString($resolved['tokens']['primary'], $css);
        }
        foreach (ThemeRegistry::DENSITIES as $density) {
            $this->assertContains('inspectra-density-'.$density, ThemeAttributes::classes(app(ThemeResolver::class)->resolve(['density'=>$density])));
        }
    }
    public function test_marker_view_escapes_classes(): void
    {
        $this->view('inspectra.theme-marker',['classes'=>ThemeAttributes::classes(['theme'=>'"><script>'])])->assertSee('inspectra-theme-corporate')->assertDontSee('<script>',false);
    }
    public function test_platform_changes_do_not_retain_previous_classes(): void
    {
        config(['inspectra-ui.platform'=>['theme'=>'compact','density'=>'compact']]);
        $this->assertContains('inspectra-theme-compact',ThemeAttributes::classes(app(ThemeResolver::class)->platform()));
        config(['inspectra-ui.platform'=>['theme'=>'corporate']]);
        $this->assertNotContains('inspectra-theme-compact',ThemeAttributes::classes(app(ThemeResolver::class)->platform()));
    }
}
