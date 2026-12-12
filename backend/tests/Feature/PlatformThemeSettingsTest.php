<?php
namespace Tests\Feature;
use App\Models\User;
use App\Support\Ui\{PlatformThemeSettings,ThemeResolver};
use Illuminate\Support\Facades\{DB,Artisan};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
final class PlatformThemeSettingsTest extends TestCase {
 protected function setUp(): void {parent::setUp();if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:'||!empty(config('database.connections.sqlite.url'))||DB::connection()->getDriverName()!=='sqlite'||DB::connection()->getDatabaseName()!==':memory:')throw new \RuntimeException('Unsafe testing database.');DB::statement('PRAGMA foreign_keys = ON');if(Artisan::call('migrate',['--force'=>true])!==0)throw new \RuntimeException(Artisan::output());}
 private function admin(): User {$u=User::factory()->create();$u->forceFill(['is_super_admin'=>true])->save();$this->actingAs($u);return $u;}
 private function settings(): array {return ['theme'=>'compact','layout'=>'top','appearance'=>'dark','density'=>'compact'];}
 public function test_persistence_and_audit(): void {$u=$this->admin();$s=app(PlatformThemeSettings::class);$s->save($this->settings(),0);$this->assertSame(1,$s->read()['revision']);$this->assertSame('compact',app(ThemeResolver::class)->platform()['theme']);$this->assertDatabaseHas('platform_ui_setting_events',['revision'=>1,'actor_id'=>$u->id]);$s->save($this->settings(),1);$this->assertDatabaseCount('platform_ui_setting_events',1);}
 public function test_non_admin_cannot_write(): void {$this->actingAs(User::factory()->create());$this->expectException(HttpException::class);app(PlatformThemeSettings::class)->save($this->settings(),0);}
 public function test_invalid_payload_is_rejected(): void {$this->admin();try{app(PlatformThemeSettings::class)->save(array_replace($this->settings(),['theme'=>'<script>']),0);$this->fail('Accepted invalid input');}catch(ValidationException){$this->assertDatabaseCount('platform_ui_setting_events',0);}}
 public function test_stale_revision_is_rejected(): void {$this->admin();$s=app(PlatformThemeSettings::class);$s->save($this->settings(),0);try{$s->save(array_replace($this->settings(),['theme'=>'corporate']),0);$this->fail('Accepted stale revision');}catch(ValidationException){$this->assertSame('compact',$s->read()['settings']['theme']);$this->assertDatabaseCount('platform_ui_setting_events',1);}}
 public function test_revoked_admin_is_denied(): void {$u=$this->admin();DB::table('users')->where('id',$u->id)->update(['is_super_admin'=>false]);$this->expectException(HttpException::class);app(PlatformThemeSettings::class)->save($this->settings(),0);}
 public function test_config_fallback_before_first_save(): void {config(['inspectra-ui.platform'=>['theme'=>'professional']]);$this->assertSame('professional',app(ThemeResolver::class)->platform()['theme']);}
 public function test_extra_fields_and_nested_values_are_rejected(): void {
  $this->admin();$service=app(PlatformThemeSettings::class);
  foreach([$this->settings()+['css'=>'evil'],array_replace($this->settings(),['theme'=>['compact']])] as $input){
   try{$service->save($input,0);$this->fail('Accepted invalid input');}catch(ValidationException){$this->assertSame(0,$service->read()['revision']);}
  }
  $this->assertDatabaseCount('platform_ui_setting_events',0);
 }
 public function test_audit_failure_rolls_back_settings(): void {
  $this->admin();$service=app(PlatformThemeSettings::class);
  DB::statement("CREATE TRIGGER reject_theme_event BEFORE INSERT ON platform_ui_setting_events BEGIN SELECT RAISE(ABORT, 'audit failure'); END");
  try{$service->save($this->settings(),0);$this->fail('Expected audit failure');}catch(\Illuminate\Database\QueryException){$this->assertSame(0,$service->read()['revision']);$this->assertDatabaseCount('platform_ui_setting_events',0);}
 }
}
