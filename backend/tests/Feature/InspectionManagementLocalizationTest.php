<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Filament\Tenant\Resources\{InspectionBaseResource,InspectionScheduleResource};
use App\Support\Ui\InspectionManagementLabels;
final class InspectionManagementLocalizationTest extends TestCase {
 public function test_catalog_parity(): void {
  $this->assertSame(array_keys(require lang_path('en/inspection-management.php')),array_keys(require lang_path('id/inspection-management.php')));
 }
 public function test_codes_stable_across_locales(): void {
  app()->setLocale('en'); $types=InspectionBaseResource::types(); $frequencies=InspectionScheduleResource::frequencies();
  app()->setLocale('id');
  $this->assertSame(array_keys($types),array_keys(InspectionBaseResource::types()));
  $this->assertSame(array_keys($frequencies),array_keys(InspectionScheduleResource::frequencies()));
  $this->assertSame('Bulanan',InspectionScheduleResource::frequencies()['monthly']);
  $this->assertSame('Draf',InspectionManagementLabels::state('draft'));
  $this->assertSame('unknown_code',InspectionManagementLabels::state('unknown_code'));
 }
}
