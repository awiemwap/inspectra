<?php
namespace Tests\Feature;
use App\Models\{TenantMembership,TenantUiSetting};
use App\Tenancy\TenantContext;
use App\Support\Ui\TenantBrandingSettings;
use Illuminate\Support\Facades\{DB,Artisan};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
final class BrandingAppearanceTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function activate(string $role='owner'): TenantMembership {$m=TenantMembership::factory()->create(['role'=>$role]);$this->actingAs($m->user);app(TenantContext::class)->activate($m->user,$m->tenant_id);return $m;}
 private function service(): TenantBrandingSettings {return app(TenantBrandingSettings::class);}
 public function test_owner_page_discard(): void {$this->activate();$p=new \App\Filament\Tenant\Pages\BrandingAppearance();$p->mount();$p->draft['brand_name']='Demo';$p->overrides['brand_name']=true;$p->discard();$this->assertSame('INSPECTRA',$p->draft['brand_name']);$this->assertSame([], $this->service()->read()['settings']);}
 public function test_viewer_page_denied(): void {$this->activate('viewer');$this->assertFalse(\App\Filament\Tenant\Pages\BrandingAppearance::canAccess());}
 public function test_switch_context_denies_old_page(): void {$this->activate();$p=new \App\Filament\Tenant\Pages\BrandingAppearance();$p->mount();$this->activate();$this->expectException(HttpException::class);$p->discard();}
 public function test_revoked_owner_denies_action(): void {$m=$this->activate();$p=new \App\Filament\Tenant\Pages\BrandingAppearance();$p->mount();DB::table('tenant_memberships')->where('id',$m->id)->update(['role'=>'viewer']);$this->expectException(HttpException::class);$p->discard();}
 public function test_stale_page_reset_denied(): void {$this->activate();$p=new \App\Filament\Tenant\Pages\BrandingAppearance();$p->mount();$this->service()->save(['brand_name'=>'Other'],0);$this->expectException(ValidationException::class);$p->resetSettings();}
}
