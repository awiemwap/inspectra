<?php
namespace Tests\Feature;
use App\Support\Ui\{TranslationMonitor,UiStringAudit,VendorLocalizationAudit};
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
final class TranslationMonitoringTest extends TestCase
{
    public function test_monitor_is_disabled_by_default(): void
    {
        config(['inspectra-localization.monitor'=>false]);
        Log::shouldReceive('notice')->never();
        app(TranslationMonitor::class)->record('missing','core.private-value','id');
        $this->assertFalse(config('inspectra-localization.monitor'));
    }
    public function test_monitor_redacts_and_deduplicates(): void
    {
        config(['inspectra-localization.monitor'=>true]);
        Log::shouldReceive('notice')->once()->with('INSPECTRA translation coverage',['kind'=>'missing','locale'=>'id','group'=>'core']);
        $monitor = new TranslationMonitor;
        $monitor->record('missing','core.private-value','id');
        $monitor->record('missing','core.another-private-value','id');
        $this->assertTrue(config('inspectra-localization.monitor'));
    }
    public function test_dynamic_fallback_is_detected(): void
    {
        config(['inspectra-localization.monitor'=>true]);
        app()->setLocale('id');
        app('translator')->setFallback('en');
        app('translator')->addLines(['core.monitor_test_only'=>'Example'],'en');
        Log::shouldReceive('notice')->once()->with('INSPECTRA translation coverage',['kind'=>'fallback','locale'=>'id','group'=>'core']);
        $this->assertSame('Example',TranslationMonitor::translate('core.monitor_test_only'));
    }
    public function test_runtime_namespace_discovery(): void
    {
        $result=VendorLocalizationAudit::inspect(base_path(),null,app('translator')->getLoader()->namespaces());
        $this->assertSame([], $result['errors'],implode("\n",$result['errors']));
    }
    public function test_ui_string_audit_detects_blade_and_javascript(): void
    {
        $root=sys_get_temp_dir().'/inspectra-ui-'.bin2hex(random_bytes(8));
        mkdir($root.'/resources/views',0777,true);
        $file=$root.'/resources/views/example.blade.php';
        try {
            file_put_contents($file,'<button>Save changes</button><script>alert("Try again")</script>');
            $warnings=implode("\n",UiStringAudit::inspect($root));
            $this->assertStringContainsString('Save changes',$warnings);
            $this->assertStringContainsString('Try again',$warnings);
        } finally {unlink($file);rmdir(dirname($file));rmdir($root.'/resources');rmdir($root);}
    }
}
