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
    public function template(): BelongsTo { return $this->belongsTo(InspectionTemplate::class, "template_id"); }
    public function questions(): HasMany { return $this->hasMany(InspectionQuestion::class, "version_id")->orderBy("position"); }
}
