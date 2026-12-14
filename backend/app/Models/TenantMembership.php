<?php
namespace App\Models;
use App\Enums\TenantRole;
use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class TenantMembership extends Model {
    use HasFactory, HasUlids;
    public function save(array $options = []) {
        if (!\App\Services\Saas\AtomicQuota::enabled()) return parent::save($options);
        return app(\App\Services\Saas\AtomicQuota::class)->saveMembership($this, fn () => parent::save($options));
    }
    protected $guarded = ['*'];
    protected $attributes = ['role' => 'viewer', 'status' => 'inactive'];
    protected function casts(): array { return ['role' => TenantRole::class, 'status' => MembershipStatus::class, 'joined_at' => 'datetime']; }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
