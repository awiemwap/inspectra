<?php
namespace App\Tenancy;
use App\Models\TenantMembership;
use App\Enums\{TenantRole, MembershipStatus, TenantStatus};
use Illuminate\Auth\Access\AuthorizationException;
final class TenantPermissions {
    public function roleAllows(string $permission): bool {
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
    public function allows(string $permission, ?string $operationOverride = null): bool {
        if (!$this->roleAllows($permission)) return false;
        if ($permission === 'subscription.manage' || (config('inspectra-commercial.enforce') === false && !app(\App\Services\Api\ApiContext::class)->active())) return true;
        [$feature, $operation] = match ($permission) {
            'dashboard.view' => ['dashboard.basic', 'read'],
            'assets.view' => ['assets.core', 'read'],
            'assets.manage' => ['assets.core', 'write'],
            'templates.view' => ['inspections.templates', 'read'],
            'templates.manage', 'templates.publish', 'templates.assign' => ['inspections.templates', 'write'],
            'schedules.manage' => ['inspections.scheduling', 'write'],
            'inspections.perform', 'inspections.verify' => ['inspections.execute', 'write'],
            'reports.view' => [null, 'read'],
            'members.manage', 'tenant.settings' => [null, 'write'],
            default => [null, 'write'],
        };
        return app(\App\Services\Saas\CommercialGate::class)->allows($feature, $operationOverride ?? $operation);
    }
    public function authorize(string $permission, ?string $operationOverride = null): void {
        if (!$this->allows($permission, $operationOverride)) throw new AuthorizationException('Permission denied.');
    }
}
