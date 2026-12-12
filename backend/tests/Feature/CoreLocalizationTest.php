<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Support\Ui\CoreLabels;
final class CoreLocalizationTest extends TestCase {
    public function test_core_catalog_parity(): void {
        $en = require lang_path('en/core.php'); $id = require lang_path('id/core.php');
        $this->assertSame(array_keys($en), array_keys($id));
    }
    public function test_core_status_keys_are_stable(): void {
        app()->setLocale('id');
        $options = CoreLabels::options(\App\Enums\TenantStatus::cases());
        $this->assertSame('Aktif', $options['active']);
        $this->assertSame('unknown', CoreLabels::status('unknown'));
        app()->setLocale('en');
        $this->assertSame('Active', CoreLabels::status('active'));
    }
}
