<?php
namespace Tests\Feature;
use App\Models\TenantMembership;
use App\Tenancy\TenantContext;
use App\Support\Ui\{UserPreferences,TenantBrandingSettings};
use Illuminate\Support\Facades\{DB,Artisan};
use Tests\TestCase;
final class UserPreferencesTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}


 private function service(): UserPreferences {return app(UserPreferences::class);}
 public function test_global_locale_persists_and_reset(): void {
  $this->activate();$s=$this->service();$s->save('global',['locale'=>'id'],0);$this->assertSame('id',$s->locale());$s->save('global',['locale'=>'id'],1);$this->assertCount(1,$s->history('global'));$s->reset('global',1);$this->assertNull($s->locale());
 }
 public function test_policy_and_corporate_color(): void {
  $this->activate();$s=$this->service();app(TenantBrandingSettings::class)->save(['primary_color'=>'#9f1239'],0);$s->save('policy',['allowed'=>['theme','appearance']],0);$s->save('tenant',['theme'=>'minimalist','appearance'=>'dark'],0);$this->assertSame('#9f1239',$s->effectiveTheme()['tokens']['primary']);$this->assertSame('dark',$s->effectiveTheme()['appearance']);$s->save('policy',['allowed'=>[]],1);$this->assertSame('corporate',$s->effectiveTheme()['theme']);
 }
 public function test_stale_revision_denied(): void {
  $this->activate();$s=$this->service();$s->save('tenant',['appearance'=>'dark'],0);$this->expectException(\Illuminate\Validation\ValidationException::class);$s->reset('tenant',0);
 }
 public function test_viewer_cannot_manage_policy(): void {
  $this->activate('viewer');$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$this->service()->save('policy',['allowed'=>[]],0);
 }
 public function test_tenant_isolation(): void {
  $a=$this->activate();$s=$this->service();$s->save('tenant',['appearance'=>'dark'],0);$this->activate();$this->assertSame([],$s->read('tenant')['settings']);$this->assertSame([],$s->history('tenant'));
 }
 public function test_branding_override_rejected(): void {
  $this->activate();$this->expectException(\Illuminate\Validation\ValidationException::class);$this->service()->save('tenant',['primary_color'=>'#000000'],0);
 }
 public function test_revoked_membership_denied(): void {
  $m=$this->activate();DB::table('tenant_memberships')->where('id',$m->id)->update(['status'=>'inactive']);$this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);$this->service()->read('tenant');
 }
 public function test_audit_failure_rolls_back(): void {
  $this->activate();$s=$this->service();DB::unprepared("CREATE TRIGGER preference_fail BEFORE INSERT ON user_ui_preferences_events BEGIN SELECT RAISE(ABORT, 'audit failure'); END");try{$s->save('global',['locale'=>'id'],0);$this->fail('Expected audit failure');}catch(\Illuminate\Database\QueryException $e){}$this->assertSame(0,$s->read('global')['revision']);
 }
}
