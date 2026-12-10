<?php
namespace App\Models;
use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Tenant extends Model {
    use HasFactory, HasUlids;
    protected $fillable = ['name', 'slug', 'timezone'];
    protected $attributes = ['status' => 'active', 'timezone' => 'Asia/Jakarta'];
    protected function casts(): array { return ['status' => TenantStatus::class]; }
    public function memberships(): HasMany { return $this->hasMany(TenantMembership::class); }
}
