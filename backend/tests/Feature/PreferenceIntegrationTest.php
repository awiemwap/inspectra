<?php
namespace Tests\Feature;
use App\Models\TenantMembership;
use App\Tenancy\TenantContext;
use App\Support\Ui\{UserPreferences,TenantBrandingSettings};
use Illuminate\Support\Facades\{DB,Artisan};
use Tests\TestCase;
final class PreferenceIntegrationTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}


 public function test_actual_presentation_resolves_user_and_preserves_brand(): void {
  $m=$this->activate();$s=app(UserPreferences::class);app(TenantBrandingSettings::class)->save(['brand_name'=>'Example','primary_color'=>'#9f1239'],0);$s->save('tenant',['appearance'=>'dark','density'=>'compact'],0);
  $p=app(\App\Support\Ui\TenantPresentation::class)->forTenant($m->tenant_id);$this->assertSame('dark',$p['theme']['appearance']);$this->assertSame('compact',$p['theme']['density']);$this->assertSame('#9f1239',$p['theme']['tokens']['primary']);$this->assertSame('Example',$p['name']);
 }
 public function test_preview_does_not_persist(): void {
  $this->activate();$s=app(UserPreferences::class);$this->assertSame('dark',$s->previewTheme(['appearance'=>'dark'])['appearance']);$this->assertSame([],$s->read('tenant')['settings']);
 }
 public function test_persistent_locale_without_session(): void {
  $m=$this->activate();app(UserPreferences::class)->save('global',['locale'=>'id'],0);$r=\Illuminate\Http\Request::create('/app');$r->setUserResolver(fn()=>$m->user);app(\App\Http\Middleware\ResolveLocale::class)->handle($r,function(){ $this->assertSame('id',app()->getLocale());return response('ok');});
 }
 public function test_policy_page_denies_viewer(): void {$this->activate('viewer');$this->assertFalse(\App\Filament\Tenant\Pages\PreferencePolicy::canAccess());$this->assertTrue(\App\Filament\Tenant\Pages\MyPreferences::canAccess());}
 public function test_platform_does_not_use_tenant_preference(): void {$this->activate();app(UserPreferences::class)->save('tenant',['appearance'=>'dark'],0);$p=app(\App\Support\Ui\TenantPresentation::class)->platform();$this->assertSame(app(\App\Support\Ui\ThemeResolver::class)->platform(),$p['theme']);}
}
