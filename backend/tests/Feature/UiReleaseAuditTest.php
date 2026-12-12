<?php
namespace Tests\Feature;
use App\Models\TenantMembership;
use App\Tenancy\TenantContext;
use App\Support\Ui\{UserPreferences,TenantBrandingAssets};
use Illuminate\Support\Facades\{DB,Artisan};
use Tests\TestCase;
final class UiReleaseAuditTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}


 public function test_clean_integrity_and_revision_drift(): void {
  $this->activate();app(UserPreferences::class)->save('tenant',['appearance'=>'dark'],0);
  $this->assertSame(0,Artisan::call('inspectra:audit-ui-integrity'));
  DB::table('tenant_user_ui_preferences')->update(['revision'=>2]);
  $this->assertSame(1,Artisan::call('inspectra:audit-ui-integrity'));
  $this->assertSame(2,(int)DB::table('tenant_user_ui_preferences')->value('revision'));
 }
 public function test_scalar_branding_metadata_falls_back(): void {
  $m=$this->activate();DB::table('tenant_branding_assets')->insert(['tenant_id'=>$m->tenant_id,'kind'=>'logo','revision'=>1,'metadata'=>json_encode('invalid'),'created_at'=>now(),'updated_at'=>now()]);
  $this->assertNull(app(TenantBrandingAssets::class)->read('logo')['metadata']);
  $this->assertNull(app(TenantBrandingAssets::class)->image('logo'));
 }
 public function test_oversized_policy_rejected(): void {
  $this->activate();$this->expectException(\Illuminate\Validation\ValidationException::class);
  app(UserPreferences::class)->save('policy',['allowed'=>array_fill(0,5,'theme')],0);
 }
}
