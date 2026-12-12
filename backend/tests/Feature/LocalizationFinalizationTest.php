<?php
namespace Tests\Feature;
use App\Support\Ui\{LocalizationAudit,LocaleFormat};
use Tests\TestCase;
final class LocalizationFinalizationTest extends TestCase {
 public function test_global_catalog_and_reference_audit(): void {
  $result=LocalizationAudit::inspect(base_path());
  $this->assertSame([], $result['errors'],implode("\n",$result['errors']));
  $this->artisan('inspectra:audit-localization',['--strict'=>true])->assertExitCode(0);
 }
 public function test_locale_format_preserves_values_and_timezone(): void {
  $date=new \DateTimeImmutable('2026-12-12T19:30:00+07:00');
  $this->assertSame('12.500,5',LocaleFormat::number(12500.5,1,'id'));
  $this->assertSame('12,500.5',LocaleFormat::number(12500.5,1,'en'));
  $this->assertSame('12 Des 2026 19:30',LocaleFormat::date($date,true,'id'));
  $this->assertSame('Dec 12, 2026 19:30',LocaleFormat::date($date,true,'en'));
  $this->assertSame('—',LocaleFormat::number(null));
  $this->assertSame('00123',LocaleFormat::number('00123'));
 }
 public function test_missing_literal_and_dynamic_keys_are_detected(): void {
  $root=sys_get_temp_dir().'/inspectra-locale-'.bin2hex(random_bytes(8));
  mkdir($root.'/lang/en',0777,true);mkdir($root.'/lang/id',0777,true);mkdir($root.'/app',0777,true);
  try {
   foreach(LocalizationAudit::CATALOGS as $group)foreach(['en','id'] as $locale)copy(lang_path("$locale/$group.php"),"$root/lang/$locale/$group.php");
   file_put_contents($root.'/app/Example.php',"<?php __('core.nonexistent_example');");
   $file=$root.'/lang/id/core.php';$catalog=require $file;unset($catalog['location_management']);file_put_contents($file,'<?php return '.var_export($catalog,true).';');
   $errors=implode("\n",LocalizationAudit::inspect($root)['errors']);
   $this->assertStringContainsString('missing id/core.location_management',$errors);
   $this->assertStringContainsString('missing en/core.nonexistent_example',$errors);
  } finally {foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST) as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($root);}
 }
}
