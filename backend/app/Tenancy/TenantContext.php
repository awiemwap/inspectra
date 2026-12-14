<?php
namespace App\Tenancy;
use App\Models\{Tenant, TenantMembership, User};
use App\Enums\{TenantStatus, MembershipStatus};
use Illuminate\Auth\Access\AuthorizationException;
final class TenantContext {
    private ?TenantMembership $membership = null;
    public function activate(User $user, string $tenantId): void {
        $this->clear();
        if (!$user->email_verified_at && $user->requiresTrialVerification()) throw new AuthorizationException('Email verification required.');
        $membership = TenantMembership::query()->with('tenant')->where('user_id', $user->getKey())->where('tenant_id', $tenantId)->first();
        if (!$membership || $membership->status !== MembershipStatus::Active || $membership->tenant?->status !== TenantStatus::Active) {
            throw new AuthorizationException('Tenant access denied.');
        }
        $this->membership = $membership;
    }
    public function id(): string {
        $membership = $this->membership;
        if (!$membership) throw new AuthorizationException('Tenant context required.');
        $fresh = TenantMembership::query()->with('tenant')->whereKey($membership->getKey())->first();
        if (!$fresh || $fresh->tenant_id !== $membership->tenant_id || $fresh->user_id !== $membership->user_id || $fresh->status !== MembershipStatus::Active || $fresh->tenant?->status !== TenantStatus::Active) {
            $this->clear();
            throw new AuthorizationException('Tenant access revoked.');
        }
        return $fresh->tenant_id;
    }
    public function clear(): void { $this->membership = null; }
}
