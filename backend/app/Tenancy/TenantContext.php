<?php
namespace App\Tenancy;
use App\Models\{Tenant, TenantMembership, User};
use App\Enums\{TenantStatus, MembershipStatus};
use Illuminate\Auth\Access\AuthorizationException;
final class TenantContext {
    private ?TenantMembership $membership = null;
    public function activate(User $user, string $tenantId): void {
        $this->clear();
        $membership = TenantMembership::query()->with('tenant')->where('user_id', $user->getKey())->where('tenant_id', $tenantId)->first();
        if (!$membership || $membership->status !== MembershipStatus::Active || $membership->tenant?->status !== TenantStatus::Active) {
            throw new AuthorizationException('Tenant access denied.');
        }
        $this->membership = $membership;
    }
    public function id(): string {
        return $this->membership?->tenant_id ?? throw new AuthorizationException('Tenant context required.');
    }
    public function clear(): void { $this->membership = null; }
}
