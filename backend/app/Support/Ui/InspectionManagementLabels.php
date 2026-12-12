<?php
namespace App\Support\Ui;
final class InspectionManagementLabels {
 public static function state(mixed $state): string {
  if ($state instanceof \BackedEnum) $state=$state->value;
  $value=(string)$state;
  $key='inspection-management.'.$value;
  return \Illuminate\Support\Facades\Lang::has($key) ? TranslationMonitor::translate($key) : $value;
 }
}
