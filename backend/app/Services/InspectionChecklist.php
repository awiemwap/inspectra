<?php
namespace App\Services;
use App\Models\{InspectionExecution,InspectionTask};
final class InspectionChecklist {
 public function snapshot(InspectionExecution $execution): array {
  $e=InspectionExecution::query()->findOrFail($execution->id);
  $task=InspectionTask::query()->findOrFail($e->task_id);
  abort_unless($task->status==='in_progress' && $e->status==='in_progress' && (int)$e->inspector_id===(int)auth()->id() && $e->version_id===$task->version_id && app(InspectionExecutionLifecycle::class)->canOpen($task),403);
  return $e->template_snapshot;
 }
}
