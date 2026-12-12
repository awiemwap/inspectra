<?php
namespace Tests\Feature;
use App\Models\TenantMembership;
use App\Tenancy\TenantContext;
use App\Support\Ui\{UserPreferences,TenantBrandingSettings};
use Illuminate\Support\Facades\{DB,Artisan};
use Tests\TestCase;
final class PreferenceSecurityTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}


 public function test_policy_revocation_rejects_stale_draft(): void {
  $this->activate();$s=app(UserPreferences::class);$s->save('policy',['allowed'=>['theme']],0);$s->save('policy',['allowed'=>[]],1);
  try{$s->save('tenant',['theme'=>'compact'],0);$this->fail('Expected rejection');}catch(\Illuminate\Validation\ValidationException $e){$this->assertArrayHasKey("preferences",$e->errors());}
  $this->assertSame(0,$s->read('tenant')['revision']);$this->assertSame([],$s->history('tenant'));
 }
 public function test_same_tenant_different_user_isolation(): void {
  $m=$this->activate();$s=app(UserPreferences::class);$s->save('tenant',['appearance'=>'dark'],0);
  $other=TenantMembership::factory()->create(['tenant_id'=>$m->tenant_id,'role'=>'viewer']);$this->actingAs($other->user);app(TenantContext::class)->activate($other->user,$m->tenant_id);
  $this->assertSame([],$s->read('tenant')['settings']);$this->assertSame([],$s->history('tenant'));
 }
 public function test_invalid_stored_values_fall_back(): void {
  $this->activate();$s=app(UserPreferences::class);$s->save('tenant',['appearance'=>'dark'],0);DB::table('tenant_user_ui_preferences')->update(['settings'=>json_encode(['appearance'=>['dark'],'primary_color'=>'#000000'])]);
  $base=app(TenantBrandingSettings::class)->resolved();$this->assertSame($base['theme'],$s->effectiveTheme());
 }
 public function test_request_identity_mismatch_does_not_read_other_locale(): void {
  $m=$this->activate();app(UserPreferences::class)->save('global',['locale'=>'id'],0);$other=\App\Models\User::factory()->create();$r=\Illuminate\Http\Request::create('/app');$r->setUserResolver(fn()=>$other);
  app(\App\Http\Middleware\ResolveLocale::class)->handle($r,function(){$this->assertSame('en',app()->getLocale());return response('ok');});
 }
 public function test_policy_payload_rejects_extra_fields(): void {
  $this->activate();$s=app(UserPreferences::class);$this->expectException(\Illuminate\Validation\ValidationException::class);$s->save('policy',['allowed'=>[],'primary_color'=>'#000000'],0);
 }
 public function test_locale_restored_on_exception(): void {
  $m=$this->activate();app(UserPreferences::class)->save('global',['locale'=>'id'],0);app()->setLocale('en');$r=\Illuminate\Http\Request::create('/app');$r->setUserResolver(fn()=>$m->user);
  try{app(\App\Http\Middleware\ResolveLocale::class)->handle($r,function(){throw new \RuntimeException('test');});$this->fail('Expected exception');}catch(\RuntimeException $e){$this->assertSame('test',$e->getMessage());} $this->assertSame('en',app()->getLocale());
 }
}
