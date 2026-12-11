<?php
namespace Tests\Feature;
use App\Support\Ui\ThemeRegistry;
use Tests\TestCase;
final class UiFoundationTest extends TestCase
{
    public function test_registry_resolves_only_known_themes(): void
    {
        $registry = app(ThemeRegistry::class);
        $this->assertSame('corporate', $registry->resolve()['key']);
        $this->assertSame('compact', $registry->resolve('compact')['key']);
        $this->assertSame('corporate', $registry->resolve('../../evil')['key']);
    }
    public function test_translation_catalogs_have_matching_keys(): void
    {
        $en = require lang_path('en/inspectra-ui.php');
        $id = require lang_path('id/inspectra-ui.php');
        $this->assertSame(array_keys($en), array_keys($id));
        $this->assertSame('Tidak ada data', __('inspectra-ui.empty', [], 'id'));
        $this->assertSame('No data', __('inspectra-ui.empty', [], 'en'));
    }
    public function test_metric_preserves_zero_and_escapes_label(): void
    {
        $view = $this->blade('<x-inspectra.metric label="&lt;script&gt;" :value="0" />');
        $view->assertSee('0');
        $view->assertDontSee('<script>', false);
    }
}
