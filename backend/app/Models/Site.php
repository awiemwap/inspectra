<?php
namespace App\Models;
use App\Models\Concerns\{BelongsToTenant, CountsCommercialQuota};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class Site extends Model {
    use HasUlids, BelongsToTenant, CountsCommercialQuota;
    private const COMMERCIAL_QUOTA = 'locations.max';
    protected $fillable = ['code', 'name', 'description', 'is_active', 'address'];
    protected $attributes = ['is_active' => true];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function buildings(): HasMany { return $this->hasMany(Building::class); }
}
