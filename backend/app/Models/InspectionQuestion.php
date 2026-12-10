<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class InspectionQuestion extends Model {
    use HasUlids, BelongsToTenant;
    protected $table = 'inspection_questions';
    protected $fillable = ['version_id', 'key', 'label', 'type', 'position', 'is_required', 'config'];
    protected $attributes = ['is_required'=>true];
    protected function casts(): array { return ['position'=>'integer','is_required'=>'boolean','config'=>'array']; }
    public function save(array $options = []) {
        return \Illuminate\Support\Facades\DB::transaction(fn()=>parent::save($options));
    }
    public function delete() {
        return \Illuminate\Support\Facades\DB::transaction(fn()=>parent::delete());
    }
    protected static function booted(): void {
        $guard = function(self $q) {
            if ($q->exists) abort_unless(!$q->isDirty('version_id'),403);
            $v = InspectionTemplateVersion::query()->lockForUpdate()->find($q->version_id);
            // Missing parent is rejected by the composite database FK.
            if ($v) abort_unless($v->status === 'draft',403);
        };
        static::saving($guard);
        static::deleting($guard);
    }
    public function version(): BelongsTo { return $this->belongsTo(InspectionTemplateVersion::class, "version_id"); }
}
