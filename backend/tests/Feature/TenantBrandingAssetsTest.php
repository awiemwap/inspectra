<?php
namespace Tests\Feature;
use App\Models\TenantMembership;
use App\Tenancy\TenantContext;
use App\Support\Ui\TenantBrandingAssets;
use Illuminate\Support\Facades\{DB,Artisan,Storage};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
final class TenantBrandingAssetsTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());Storage::fake('local');}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}
 private function png(): string {$im=imagecreatetruecolor(120,60);ob_start();imagepng($im);return ob_get_clean();}
 private function service(): TenantBrandingAssets {return app(TenantBrandingAssets::class);}
 public function test_upload_replace_remove(): void {$this->activate();$s=$this->service();$s->upload('logo',$this->png(),0);$m=$s->read('logo')['metadata'];$this->assertSame(120,$m['width']);$this->assertSame($m['sha256'],hash('sha256',$s->image('logo')));$s->upload('logo',$this->png(),1);$s->remove('logo',2);$this->assertNull($s->image('logo'));$this->assertSame(3,$s->read('logo')['revision']);$this->assertCount(3,$s->history('logo'));}
 public function test_favicon_dimensions(): void {$this->activate();$s=$this->service();$s->upload('favicon',$this->png(),0);$this->assertSame([64,64],array_slice(getimagesizefromstring($s->image('favicon')),0,2));}
 public function test_invalid_image(): void {$this->activate();$this->expectException(ValidationException::class);$this->service()->upload('logo','<?php echo 1;',0);}
 public function test_stale_revision(): void {$this->activate();$s=$this->service();$s->upload('logo',$this->png(),0);$this->expectException(ValidationException::class);$s->remove('logo',0);}
 public function test_isolation_and_delivery(): void {$a=$this->activate();$s=$this->service();$s->upload('logo',$this->png(),0);$this->get(route('inspectra.branding.asset',['tenant'=>$a->tenant_id,'kind'=>'logo']))->assertOk()->assertHeader('Content-Type','image/png');$this->activate();$this->assertNull($s->image('logo'));$this->get(route('inspectra.branding.asset',['tenant'=>$a->tenant_id,'kind'=>'logo']))->assertForbidden();}
 public function test_viewer_denied(): void {$this->activate('viewer');$this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);$this->service()->upload('logo',$this->png(),0);}
 public function test_policy_and_integrity(): void {$this->activate();$s=$this->service();$s->upload('logo',$this->png(),0);$m=$s->read('logo')['metadata'];config(['inspectra-branding.allowed_assets'=>[]]);$this->assertNull($s->image('logo'));config(['inspectra-branding.allowed_assets'=>['logo']]);Storage::disk('local')->put($m['path'],'corrupt');$this->assertNull($s->image('logo'));}
 public function test_audit_rollback(): void {$this->activate();$s=$this->service();$s->upload('logo',$this->png(),0);$before=$s->read('logo');DB::statement("CREATE TRIGGER reject_asset_event BEFORE INSERT ON tenant_branding_asset_events BEGIN SELECT RAISE(ABORT, 'audit failure'); END");try{$s->upload('logo',$this->png(),1);$this->fail('Expected failure');}catch(\Illuminate\Database\QueryException){$this->assertSame($before,$s->read('logo'));$this->assertNotNull($s->image('logo'));}}
 public function test_cleanup_preserves_active(): void {$m=$this->activate();$s=$this->service();$s->upload('logo',$this->png(),0);$old=$s->read('logo')['metadata']['path'];$s->upload('logo',$this->png(),1);$active=$s->read('logo')['metadata']['path'];foreach([$old,$active] as $p)touch(Storage::disk('local')->path($p),time()-172800);$this->artisan('inspectra:cleanup-branding-assets')->assertSuccessful();Storage::disk('local')->assertExists($old);$this->artisan('inspectra:cleanup-branding-assets',['--apply'=>true])->assertSuccessful();Storage::disk('local')->assertMissing($old);Storage::disk('local')->assertExists($active);}
}
