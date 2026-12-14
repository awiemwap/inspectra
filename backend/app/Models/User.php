<?php
namespace App\Models;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, \Filament\Models\Contracts\HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    protected function casts(): array {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_super_admin' => 'boolean'];
    }
    public function tenantMemberships(): \Illuminate\Database\Eloquent\Relations\HasMany {
        return $this->hasMany(TenantMembership::class);
    }
    public function requiresTrialVerification(): bool {
        return (bool) $this->getAttribute('trial_verification_required');
    }
    public function canAccessPanel(Panel $panel): bool {
        if ($panel->getId() === 'app' && !$this->email_verified_at && $this->requiresTrialVerification()) return false;
        return match ($panel->getId()) {
            'admin' => $this->is_super_admin === true,
            'app' => $this->activeTenants()->exists(),
            default => false,
        };
    }
    public function activeTenants(): \Illuminate\Database\Eloquent\Builder {
        return Tenant::query()->where('status', 'active')->whereHas('memberships', fn ($q) => $q->where('user_id', $this->getKey())->where('status', 'active'));
    }
    public function getTenants(Panel $panel): \Illuminate\Support\Collection {
        return $panel->getId() === 'app' ? $this->activeTenants()->orderBy('name')->get() : collect();
    }
    public function canAccessTenant(\Illuminate\Database\Eloquent\Model $tenant): bool {
        return ($this->email_verified_at || !$this->requiresTrialVerification()) && $tenant instanceof Tenant && $this->activeTenants()->whereKey($tenant->getKey())->exists();
    }
}
