<?php
namespace Tests\Feature;
use App\Models\{TenantMembership,TenantUiSetting};
use App\Tenancy\TenantContext;
use App\Support\Ui\TenantBrandingSettings;
use Illuminate\Support\Facades\{DB,Artisan};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
final class TenantBrandingSettingsTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}
 private function service(): TenantBrandingSettings {return app(TenantBrandingSettings::class);}
 public function test_save_reset_and_audit(): void {$m=$this->activate();$s=$this->service();$s->save(['brand_name'=>'Demo','theme'=>'compact'],0);$this->assertSame('compact',$s->resolved()['theme']['theme']);$s->save(['theme'=>'compact','brand_name'=>'Demo'],1);$this->assertDatabaseCount('tenant_branding_events',1);$s->reset(1);$this->assertSame([], $s->read()['settings']);$this->assertDatabaseHas('tenant_branding_events',['tenant_id'=>$m->tenant_id,'revision'=>2,'actor_id'=>$m->user_id]);}
 public function test_isolation(): void {$a=$this->activate();$s=$this->service();$s->save(['brand_name'=>'A'],0);$this->activate();$this->assertSame([], $s->read()['settings']);$this->assertSame(0,TenantUiSetting::query()->count());$this->assertSame([], $s->history());}
 public function test_viewer_cannot_write(): void {$this->activate('viewer');$this->expectException(HttpException::class);$this->service()->save(['brand_name'=>'A'],0);}
 public function test_revoked_owner_cannot_write(): void {$m=$this->activate();DB::table('tenant_memberships')->where('id',$m->id)->update(['role'=>'viewer']);$this->expectException(HttpException::class);$this->service()->save(['brand_name'=>'A'],0);}
 public function test_invalid_values(): void {$this->activate();foreach([['primary_color'=>'#ffffff'],['brand_name'=>'<script>'],['theme'=>['compact']],['css'=>'evil'],['hide_powered_by'=>true]] as $v){try{$this->service()->save($v,0);$this->fail('Accepted invalid branding');}catch(ValidationException){$this->assertDatabaseCount('tenant_branding_events',0);}}}
 public function test_stale_revision(): void {$this->activate();$s=$this->service();$s->save(['theme'=>'compact'],0);$this->expectException(ValidationException::class);$s->reset(0);}
 public function test_policy_revocation_and_contrast(): void {$this->activate();$s=$this->service();$s->save(['primary_color'=>'#1D4ED8'],0);$this->assertSame('#1d4ed8',$s->resolved()['primary_color']);config(['inspectra-branding.allowed_fields'=>[]]);$this->assertSame([], $s->resolved()['branding']);$this->assertGreaterThanOrEqual(4.5,TenantBrandingSettings::contrast('#1d4ed8'));}
 public function test_audit_failure_rolls_back(): void {$this->activate();DB::statement("CREATE TRIGGER reject_brand_event BEFORE INSERT ON tenant_branding_events BEGIN SELECT RAISE(ABORT, 'audit failure'); END");try{$this->service()->save(['theme'=>'compact'],0);$this->fail('Expected failure');}catch(\Illuminate\Database\QueryException){$this->assertDatabaseCount('tenant_ui_settings',0);$this->assertDatabaseCount('tenant_branding',0);}}
}
