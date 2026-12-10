<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class Building extends Model {
    use HasUlids, BelongsToTenant;
    protected $fillable = ['code', 'name', 'description', 'is_active', 'site_id'];
    protected $attributes = ['is_active' => true];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function floors(): HasMany { return $this->hasMany(Floor::class); }
}
