<?php
namespace App\Support\Ui;
final class InspectionExecutionLabels {
 public static function state(mixed $value): string {
  $value=(string)$value;
  $key='inspection-execution.'.$value;
  return \Illuminate\Support\Facades\Lang::has($key) ? TranslationMonitor::translate($key) : InspectionManagementLabels::state($value);
 }
 public static function message(string $value): string {
  $key=match($value) {
   'Complete all required questions and save draft first.' => 'inspection-execution.complete_all_required_questions_and_save_draft_first',
   'Evidence integrity check failed.' => 'inspection-execution.evidence_integrity_check_failed',
   'Valid decision and return reason required.' => 'inspection-execution.valid_decision_and_return_reason_required',
   'Invalid image or image exceeds permitted size.' => 'inspection-execution.invalid_image_or_image_exceeds_permitted_size',
   'Unknown question.' => 'inspection-execution.unknown_question',
   'Review the nonconformity and determine corrective action.' => 'inspection-execution.review_the_nonconformity_and_determine_corrective_action',
   default => null,
  };
  return $key===null ? self::state($value) : TranslationMonitor::translate($key);
 }
}
