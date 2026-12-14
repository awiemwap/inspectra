<?php
namespace App\Models;
use App\Models\Concerns\{BelongsToTenant, CountsCommercialQuota};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Asset extends Model {
    use HasUlids, BelongsToTenant, CountsCommercialQuota;
    private const COMMERCIAL_QUOTA = 'assets.max';
    protected $fillable = ['code', 'name', 'description', 'is_active', 'asset_type_id', 'area_id', 'serial_number', 'attributes_data'];
    protected $attributes = ['is_active' => true];
    protected function casts(): array { return ['is_active' => 'boolean', 'attributes_data' => 'array']; }
    public function type(): BelongsTo { return $this->belongsTo(AssetType::class, 'asset_type_id'); }
    public function area(): BelongsTo { return $this->belongsTo(Area::class); }
}
