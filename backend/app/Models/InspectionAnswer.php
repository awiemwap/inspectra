<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InspectionAnswer extends Model {
 use HasUlids, BelongsToTenant;
 protected $guarded=['*'];
 protected function casts(): array { return ['value'=>'json']; }
 protected static function booted(): void {
  static::saving(fn()=>abort(403,'Answer lifecycle is not enabled.'));
  static::deleting(fn()=>abort(403,'Answer history must be retained.'));
 }
 public function execution(): BelongsTo { return $this->belongsTo(InspectionExecution::class,'execution_id'); }
 public function question(): BelongsTo { return $this->belongsTo(InspectionQuestion::class,'question_id'); }
}
