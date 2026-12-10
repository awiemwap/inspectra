<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class InspectionTemplateVersion extends Model {
    use HasUlids, BelongsToTenant;
    protected $table = 'inspection_template_versions';
    protected $fillable = ['template_id', 'version', 'title', 'instructions'];
    protected $attributes = ['status'=>'draft'];
    protected function casts(): array { return ['version'=>'integer','published_at'=>'datetime']; }
    public function save(array $options = []) {
        return \Illuminate\Support\Facades\DB::transaction(fn()=>parent::save($options));
    }
    public function delete() {
        return \Illuminate\Support\Facades\DB::transaction(fn()=>parent::delete());
    }
    protected static function booted(): void {
        static::saving(function (self $v) {
            if (!$v->exists) { abort_unless($v->status === 'draft' && !$v->published_at,403); return; }
            $fresh = self::query()->lockForUpdate()->findOrFail($v->getKey());
            abort_unless(!$v->isDirty(['template_id','version']),403);
            if ($fresh->status !== 'draft') {
                abort_unless(!$v->isDirty(['title','instructions','published_at']) && ($v->status === $fresh->status || ($fresh->status === 'published' && $v->status === 'archived')),403);
            }
            abort_unless($fresh->status !== 'draft' || in_array($v->status,['draft','published'],true),403);
        });
        static::deleting(fn(self $v) => abort_unless(self::query()->lockForUpdate()->findOrFail($v->getKey())->status === 'draft',403));
    }
    public function template(): BelongsTo { return $this->belongsTo(InspectionTemplate::class, "template_id"); }
    public function questions(): HasMany { return $this->hasMany(InspectionQuestion::class, "version_id")->orderBy("position"); }
}
