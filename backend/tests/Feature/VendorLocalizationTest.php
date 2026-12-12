<?php
namespace Tests\Feature;
use App\Support\Ui\VendorLocalizationAudit;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;
final class VendorLocalizationTest extends TestCase
{
    public function test_installed_vendor_catalogs_pass(): void
    {
        $result = VendorLocalizationAudit::inspect(base_path());
        $this->assertSame([], $result['errors'], implode("\n",$result['errors']));
        $this->artisan('inspectra:audit-vendor-localization',['--strict'=>true])->assertExitCode(0);
    }
    public function test_nested_missing_and_placeholder_mismatch(): void
    {
        $errors = VendorLocalizationAudit::compare(['a'=>['b'=>'Hello :name','c'=>'Required']], ['a'=>['b'=>'Halo']], 'fixture');
        $this->assertCount(2,$errors);
        $this->assertStringContainsString('placeholder mismatch',$errors[0]);
        $this->assertStringContainsString('missing Indonesian',$errors[1]);
    }
    public function test_runtime_translation_overrides_and_validation(): void
    {
        $previous = app()->getLocale();
        try {
            app()->setLocale('id');
            $this->assertSame('(wajib)',__('filament::components/required-mark.label'));
            $this->assertSame('Tidak ada Aset',__('filament-tables::table.empty.heading',['model'=>'Aset']));
            $this->assertSame('Alamat email tidak dapat diubah',__('filament-panels::auth/http/controllers/email-change-verification-controller.notifications.rejected.title'));
            $this->assertSame('Kolom jumlah harus minimal 5.',Validator::make(['jumlah'=>2],['jumlah'=>'numeric|min:5'])->errors()->first('jumlah'));
            app()->setLocale('en');
            $this->assertSame('(required)',__('filament::components/required-mark.label'));
        } finally { app()->setLocale($previous); }
    }
}
