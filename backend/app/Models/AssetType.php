<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssetType extends Model {
    use HasUlids, BelongsToTenant;
    protected $fillable = ['code', 'name', 'description', 'is_active', 'asset_category_id', 'attribute_schema'];
    protected $attributes = ['is_active' => true];
    protected function casts(): array { return ['is_active' => 'boolean', 'attribute_schema' => 'array']; }
    public function category(): BelongsTo { return $this->belongsTo(AssetCategory::class, 'asset_category_id'); }
}
