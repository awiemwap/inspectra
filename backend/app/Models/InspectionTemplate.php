<?php
namespace App\Models;
use App\Models\Concerns\{BelongsToTenant, CountsCommercialQuota};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class InspectionTemplate extends Model {
    use HasUlids, BelongsToTenant, CountsCommercialQuota;
    private const COMMERCIAL_QUOTA = 'templates.max';
    protected $table = 'inspection_templates';
    protected $fillable = ['code', 'name', 'description'];
    
    public function versions(): HasMany { return $this->hasMany(InspectionTemplateVersion::class, "template_id"); }
}
