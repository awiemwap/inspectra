<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class InspectionExecution extends Model {
 use HasUlids, BelongsToTenant;
 protected $guarded=['*'];
 protected $attributes=['status'=>'in_progress'];
 protected function casts(): array { return ['template_snapshot'=>'array','started_at'=>'immutable_datetime','submitted_at'=>'immutable_datetime']; }
 protected static function booted(): void {
  // Foundation only: no execution writes until the authorized lifecycle service exists.
  static::saving(fn()=>abort(403,'Execution lifecycle is not enabled.'));
  static::deleting(fn()=>abort(403,'Execution history must be retained.'));
 }
 public function task(): BelongsTo { return $this->belongsTo(InspectionTask::class,'task_id'); }
 public function version(): BelongsTo { return $this->belongsTo(InspectionTemplateVersion::class,'version_id'); }
 public function inspector(): BelongsTo { return $this->belongsTo(User::class,'inspector_id'); }
 public function answers(): HasMany { return $this->hasMany(InspectionAnswer::class,'execution_id'); }
}
