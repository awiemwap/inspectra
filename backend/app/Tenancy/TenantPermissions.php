<?php
namespace App\Tenancy;
use App\Models\TenantMembership;
use App\Enums\{TenantRole, MembershipStatus, TenantStatus};
use Illuminate\Auth\Access\AuthorizationException;
final class TenantPermissions {
    public function allows(string $permission): bool {
        $user = auth()->user();
        if (!$user instanceof \App\Models\User) return false;
        try { $id = app(TenantContext::class)->id(); } catch (AuthorizationException) { return false; }
        $m = TenantMembership::query()->with('tenant')->where('tenant_id', $id)->where('user_id', $user->getKey())->first();
        if (!$m || $m->status !== MembershipStatus::Active || $m->tenant?->status !== TenantStatus::Active) return false;
        $roles = match ($permission) {
            'dashboard.view', 'assets.view', 'templates.view' => TenantRole::cases(),
            'assets.manage', 'templates.manage', 'templates.publish', 'templates.assign', 'schedules.manage', 'inspections.verify' => [TenantRole::Owner, TenantRole::Admin, TenantRole::Supervisor],
            'inspections.perform' => [TenantRole::Owner, TenantRole::Admin, TenantRole::Supervisor, TenantRole::Inspector],
            'reports.view' => [TenantRole::Owner, TenantRole::Admin, TenantRole::Supervisor, TenantRole::Viewer],
            'members.manage' => [TenantRole::Owner, TenantRole::Admin],
            'tenant.settings', 'subscription.manage' => [TenantRole::Owner],
            default => [],
        };
        return in_array($m->role, $roles, true);
    }
    public function authorize(string $permission): void {
        if (!$this->allows($permission)) throw new AuthorizationException('Permission denied.');
    }
}
