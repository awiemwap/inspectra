<?php
namespace Tests\Feature;
use App\Support\Ui\LocaleFormat;
use Tests\TestCase;
final class LocaleDisplayTest extends TestCase {
 public function test_explicit_numeric_display_preserves_identifiers(): void {
  $this->assertSame('1.250,75',LocaleFormat::numeric('1250.75',2,'id'));
  $this->assertSame('98.50%',LocaleFormat::percent(98.5,2,'en'));
  $this->assertSame('00123',LocaleFormat::number('00123'));
 }
 public function test_timestamp_display_is_safe(): void {
  $this->assertSame('12 Des 2026 20:52',LocaleFormat::timestamp('2026-12-12 20:52:00',true,'id'));
  $this->assertSame('—',LocaleFormat::timestamp('2026-02-30'));
  $this->assertSame('—',LocaleFormat::timestamp(null));
 }
 public function test_landing_catalogs_and_display_fallback(): void {
  app()->setLocale('id');
  $this->assertSame('Dasbor',__('localization.landing_0'));
  $this->assertSame('Dasbor',\App\Support\Ui\TranslationMonitor::translate('localization.landing_0'));
 }
}
