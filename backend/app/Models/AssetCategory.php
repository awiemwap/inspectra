<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssetCategory extends Model {
    use HasUlids, BelongsToTenant;
    protected $fillable = ['code', 'name', 'description', 'is_active'];
    protected $attributes = ['is_active' => true];
    protected function casts(): array { return ['is_active' => 'boolean']; }
}
