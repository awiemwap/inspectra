<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\Lang;
use App\Support\Ui\InspectionExecutionLabels;
final class InspectionExecutionLocalizationTest extends TestCase {
 public function test_catalog_parity_and_literal_references(): void {
  $this->assertSame(array_keys(require lang_path('en/inspection-execution.php')),array_keys(require lang_path('id/inspection-execution.php')));
  $files=[
   'app/Filament/Tenant/Resources/InspectionTaskResource.php',
   'app/Filament/Tenant/Resources/InspectionTaskResource/Pages/InspectionReviewPage.php',
   'app/Filament/Tenant/Resources/InspectionTaskResource/Pages/InspectionChecklistPage.php',
   'app/Filament/Tenant/Resources/InspectionTaskResource/Pages/InspectionResultPage.php',
   'app/Support/Ui/InspectionExecutionLabels.php',
   'resources/views/inspectra/inspection-checklist.blade.php',
   'resources/views/inspectra/inspection-review.blade.php',
   'resources/views/inspectra/inspection-result.blade.php',
   'resources/views/inspectra/inspection-location.blade.php'
  ];
  $keys=['core.location_management'];
  foreach($files as $file){
   $source=file_get_contents(base_path($file));
   preg_match_all("/['\"]((?:core|inspection-management|inspection-execution)\\.[a-z0-9_]+)['\"]/",$source,$matches);
   $keys=array_merge($keys,$matches[1]);
  }
  foreach(array_unique($keys) as $key) foreach(['en','id'] as $locale) $this->assertTrue(Lang::hasForLocale($key,$locale),"Missing $locale:$key");
 }
 public function test_execution_labels_preserve_unknown_codes(): void {
  app()->setLocale('id');
  $this->assertSame('Akurasi GPS rendah',InspectionExecutionLabels::state('poor_accuracy'));
  $this->assertSame('Tidak berlaku',InspectionExecutionLabels::state('na'));
  $this->assertSame('unknown_code',InspectionExecutionLabels::state('unknown_code'));
  app()->setLocale('en');
  $this->assertSame('Poor GPS accuracy',InspectionExecutionLabels::state('poor_accuracy'));
 }
}
