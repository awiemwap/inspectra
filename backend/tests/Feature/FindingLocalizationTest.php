<?php
namespace Tests\Feature;
use Tests\TestCase;
final class FindingLocalizationTest extends TestCase {
 public function test_catalog_parity_and_references(): void {
  foreach (['findings','work-orders'] as $catalog) {
   $this->assertSame(array_keys(require lang_path('en/'.$catalog.'.php')),array_keys(require lang_path('id/'.$catalog.'.php')));
  }
  foreach (['app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/ListCorrectiveFindings.php','app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/BulkFindingPage.php','app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/WorkOrdersPage.php','app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/FindingAnalyticsPage.php','app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/BulkApprovalPage.php','app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/FindingTemplatePage.php','app/Filament/Tenant/Resources/CorrectiveFindingResource/Pages/FindingDetailPage.php','app/Filament/Tenant/Resources/CorrectiveFindingResource.php','resources/views/inspectra/finding-analytics.blade.php','resources/views/inspectra/work-orders.blade.php','resources/views/inspectra/finding-templates.blade.php','resources/views/inspectra/bulk-approval.blade.php','resources/views/inspectra/bulk-finding.blade.php','resources/views/inspectra/finding-detail.blade.php'] as $file) {
   preg_match_all("~__\\('((?:findings|work-orders)\\.[a-z0-9_]+)'\\)~",file_get_contents(base_path($file)),$matches);
   foreach ($matches[1] as $key) foreach (['en','id'] as $locale) $this->assertTrue(\Illuminate\Support\Facades\Lang::hasForLocale($key,$locale),$file.': '.$key);
  }
 }
 public function test_state_labels_preserve_codes(): void {
  app()->setLocale('id'); $this->assertSame('Terbuka',\App\Support\Ui\FindingLabels::state('open'));
  app()->setLocale('en'); $this->assertSame('Open',\App\Support\Ui\FindingLabels::state('open'));
  $this->assertSame('unknown_code',\App\Support\Ui\FindingLabels::state('unknown_code'));
 }
}
