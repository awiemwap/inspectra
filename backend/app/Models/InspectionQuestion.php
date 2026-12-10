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
    public function version(): BelongsTo { return $this->belongsTo(InspectionTemplateVersion::class, "version_id"); }
}
