<?php
namespace Tests\Feature;
use App\Support\Ui\{ThemeRegistry,ThemeResolver,ThemeAttributes};
use Tests\TestCase;
final class ThemeIntegrationTest extends TestCase {
 public function test_navigation_palette_has_white_text_contrast(): void {
  foreach(ThemeRegistry::THEMES as $key){
   $hex=app(ThemeRegistry::class)->resolve($key)['primary'];
   $rgb=array_map(fn($v)=>hexdec($v)/255,str_split(substr($hex,1),2));
   $linear=array_map(fn($v)=>$v<=.04045?$v/12.92:(($v+.055)/1.055)**2.4,$rgb);
   $l=.2126*$linear[0]+.7152*$linear[1]+.0722*$linear[2];
   $this->assertGreaterThanOrEqual(4.5,1.05/($l+.05),$key);
  }
 }
 public function test_navigation_css_has_scoped_chrome_and_dropdown_exclusion(): void {
  $css=file_get_contents(resource_path('css/inspectra/design-tokens.css'));
  foreach(['.fi-topbar { background: var(--inspectra-nav-bg)',':not(.fi-dropdown-panel *)','.fi-simple-main',':focus-visible','forced-colors: active'] as $needle)$this->assertStringContainsString($needle,$css);
 }
 public function test_snapshot_resolution_does_not_retain_other_settings(): void {
  $r=app(ThemeResolver::class);config(['inspectra-ui.platform'=>['theme'=>'corporate']]);
  $this->assertSame('compact',$r->platformFromSettings(['theme'=>'compact'])['theme']);
  $this->assertSame('corporate',$r->platformFromSettings(['theme'=>['evil']])['theme']);
  $this->assertSame('corporate',$r->platformFromSettings([])['theme']);
 }
}
