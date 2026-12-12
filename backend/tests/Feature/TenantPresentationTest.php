<?php
namespace Tests\Feature;
use App\Models\TenantMembership;
use App\Tenancy\TenantContext;
use App\Support\Ui\{TenantPresentation,TenantBrandingSettings,TenantBrandingAssets};
use Illuminate\Support\Facades\{DB,Artisan,Storage};
use Tests\TestCase;
final class TenantPresentationTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}

 private function presentation(): TenantPresentation {return app(TenantPresentation::class);}
 public function test_tenant_overrides_and_platform_isolation(): void {
  $m=$this->activate();app(TenantBrandingSettings::class)->save(['brand_name'=>'Tenant A','tagline'=>'Safety','theme'=>'professional','primary_color'=>'#9f1239','layout'=>'top','appearance'=>'dark','density'=>'compact'],0);
  $p=$this->presentation()->forTenant($m->tenant_id);
  $this->assertSame('Tenant A',$p['name']);$this->assertSame('#9f1239',$p['theme']['tokens']['primary']);$this->assertSame('top',$p['theme']['layout']);$this->assertSame('dark',$p['theme']['appearance']);$this->assertSame('compact',$p['theme']['density']);
  $this->assertSame('INSPECTRA',$this->presentation()->platform()['name']);
  $this->assertNull($this->presentation()->platform()['tenant']);
 }
 public function test_switching_does_not_retain_branding(): void {
  $a=$this->activate();app(TenantBrandingSettings::class)->save(['brand_name'=>'Tenant A'],0);
  $b=$this->activate();$this->assertSame('INSPECTRA',$this->presentation()->forTenant($b->tenant_id)['name']);
  $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$this->presentation()->forTenant($a->tenant_id);
 }
 public function test_policy_revocation_and_attribution(): void {
  $m=$this->activate();config(['inspectra-branding.allow_hide_powered_by'=>true]);app(TenantBrandingSettings::class)->save(['brand_name'=>'Custom','hide_powered_by'=>true],0);
  $this->assertTrue($this->presentation()->forTenant($m->tenant_id)['hide']);
  config(['inspectra-branding.allow_hide_powered_by'=>false,'inspectra-branding.allowed_fields'=>[]]);$p=$this->presentation()->forTenant($m->tenant_id);$this->assertFalse($p['hide']);$this->assertSame('INSPECTRA',$p['name']);
 }
 public function test_revoked_membership_denies_presentation(): void {
  $m=$this->activate();DB::table('tenant_memberships')->where('id',$m->id)->update(['status'=>'inactive']);
  $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);$this->presentation()->forTenant($m->tenant_id);
 }
 public function test_asset_revision_and_corruption_fallback(): void {
  Storage::fake('local');$m=$this->activate();$s=app(TenantBrandingAssets::class);$im=imagecreatetruecolor(32,32);ob_start();imagepng($im);$bytes=ob_get_clean();
  $s->upload('favicon',$bytes,0);$p=$this->presentation()->forTenant($m->tenant_id);$this->assertStringContainsString('v=1',$p['favicon']);
  $s->upload('favicon',$bytes,1);$this->assertStringContainsString('v=2',$this->presentation()->forTenant($m->tenant_id)['favicon']);
  Storage::disk('local')->put($s->read('favicon')['metadata']['path'],'corrupt');$this->assertNull($this->presentation()->forTenant($m->tenant_id)['favicon']);
 }
 public function test_brand_logo_escapes_text(): void {
  $this->view('inspectra.tenant-brand-logo',['presentation'=>['logo'=>null,'name'=>'<script>alert(1)</script>']])->assertDontSee('<script>',false)->assertSee('&lt;script&gt;',false);
 }
}
