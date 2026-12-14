<?php

namespace App\Services\Saas;

use App\Tenancy\TenantContext;
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\DB;

/** Preview only; alpha.2 does not replace RBAC or gate existing operations. */
final class SubscriptionPolicy
{
    public function version(int $id, bool $lock = false): array
    {
        $query = DB::table('subscription_plan_versions')->where('id', $id)->where('status', 'published');
        $row = ($lock ? $query->sharedLock() : $query)->first();
        if (!$row) CommercialRules::reject('versionId');
        return app(PlanCatalog::class)->snapshot($row);
    }

    public function validatePlan(array $sub, array $version): void
    {
        if ($version['id'] !== $sub['plan_version_id'] ||
            ($version['settings']['billing_interval'] === 'trial') !== ($sub['base_state'] === 'trial')) {
            CommercialRules::reject('versionId');
        }
    }

    private function blank(string $state): array
    {
        return ['state' => $state, 'can_read' => false, 'can_write' => false, 'can_export' => false,
            'can_manage_billing' => false, 'features' => array_fill_keys(array_keys(SaasRegistry::FEATURES), false),
            'quotas' => array_fill_keys(array_keys(SaasRegistry::QUOTAS), ['mode' => 'limited', 'limit' => 0]),
            'subscription' => null, 'version' => null];
    }

    /** No DB/auth; input must be validated snapshots from the service. */
    public function evaluate(string $tenantStatus, ?array $sub, ?array $version, iterable $grants, string $now): array
    {
        $state = CommercialRules::state($tenantStatus, $sub, $now);
        $result = $this->blank($state);
        if (!$sub) return $result;
        if (!$version) return $this->blank('invalid');
        $this->validatePlan($sub, $version);
        $flags = $version['settings']['feature_flags'];
        $quotas = $version['settings']['quota_limits'];
        $overrides = [];
        $increases = [];
        foreach ($grants as $grant) {
            if ($grant['tenant_id'] !== $sub['tenant_id'] || $grant['subscription_id'] !== $sub['id']) {
                CommercialRules::reject('grant');
            }
            if (!CommercialRules::activeGrant($grant, $now)) continue;
            $key = $grant['registry_key'];
            switch ($grant['kind']) {
                case 'feature_addon': $flags[$key] = true; break;
                case 'quota_addon': $increases[$key][] = $grant['amount']; break;
                case 'feature_override':
                case 'quota_override':
                    if (isset($overrides[$key])) CommercialRules::reject('grant');
                    $overrides[$key] = $grant;
                    break;
                default: CommercialRules::reject('grant');
            }
        }
        foreach ($overrides as $key => $grant) {
            if ($grant['kind'] === 'feature_override') {
                $flags[$key] = $grant['mode'] === 'allow';
            } else {
                $quotas[$key] = ['mode' => $grant['mode'], 'limit' => $grant['amount']];
            }
        }
        foreach ($increases as $key => $amounts) {
            if (isset($overrides[$key]) || $quotas[$key]['mode'] === 'unlimited') continue;
            foreach ($amounts as $n) {
                if ($n > SaasRegistry::MAX_LIMIT - $quotas[$key]['limit']) CommercialRules::reject('amount');
                $quotas[$key]['limit'] += $n;
            }
        }
        SaasRegistry::assertGraph(SaasRegistry::FEATURES);
        // Monotonic disabling: dependencies can only remove capability, never imply grants.
        do {
            $changed = false;
            foreach (SaasRegistry::FEATURES as $key => $definition) {
                foreach ($definition['depends'] as $dep) {
                    if ($flags[$key] && !$flags[$dep]) {
                        $flags[$key] = false;
                        $changed = true;
                    }
                }
            }
        } while ($changed);
        $writable = in_array($state, ['active', 'trial'], true);
        $readable = $writable || in_array($state, ['grace_period', 'read_only'], true);
        return array_replace($result, ['can_read' => $readable, 'can_write' => $writable, 'can_export' => $readable,
            'can_manage_billing' => $readable, 'features' => $flags, 'quotas' => $quotas,
            'subscription' => $sub, 'version' => $version]);
    }

    public function allows(array $policy, string $feature, string $operation): bool
    {
        $gate = match ($operation) {
            'read' => 'can_read', 'write' => 'can_write', 'export' => 'can_export', default => null,
        };
        return $gate !== null && isset(SaasRegistry::FEATURES[$feature]) && ($policy[$gate] ?? false) === true
            && ($policy['features'][$feature] ?? false) === true;
    }

    private function resolve(string $tenantId, bool $lock = false): array
    {
        $query = DB::table('tenants')->where('id', $tenantId);
        $tenant = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($tenant, 404);
        $query = DB::table('tenant_subscriptions')->where('tenant_id', $tenantId);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        if (!$row) return $this->blank($tenant->status === 'active' ? 'unmapped' : 'administratively_blocked');
        try {
            $sub = CommercialRules::subscriptionSnapshot($row);
            $version = $this->version($sub['plan_version_id'], $lock);
            $now = CommercialRules::now();
            $grants = DB::table('tenant_commercial_grants')->where('tenant_id', $tenantId)
                ->where('starts_at', '<=', $now)->where('ends_at', '>', $now)
                ->where(fn ($q) => $q->whereNull('revoked_at')->orWhere('revoked_at', '>', $now))
                ->orderBy('id');
            $grants = ($lock ? $grants->lockForUpdate() : $grants)->cursor()->map(fn ($g) => CommercialRules::grantSnapshot($g));
            return $this->evaluate($tenant->status, $sub, $version, $grants, $now);
        } catch (\Illuminate\Validation\ValidationException | \Symfony\Component\HttpKernel\Exception\HttpException | \JsonException | \LogicException | \TypeError $e) {
            return $this->blank('invalid');
        }
    }

    /** Internal quota writer only: caller already holds the tenant row lock and authorized the actor. */
    public function forLockedQuota(string $tenantId): array
    {
        if (DB::transactionLevel() < 1) throw new \LogicException('Quota transaction required.');
        $policy = $this->resolve($tenantId, true);
        unset($policy['version'], $policy['subscription']);
        return $policy;
    }

    /** Only for a public QR request whose identity proof and explicit opt-in were already verified.
     * Return capabilities, never subscription, grants, pricing or tenant membership data.
     */
    public function forPublicAssetQr(string $tenantId): array
    {
        if (config('inspectra-commercial.enforce') === false) {
            return ['view'=>true,'history'=>true];
        }
        $policy = $this->resolve($tenantId);
        return [
            'view'=>$this->allows($policy,'assets.core','read') && $this->allows($policy,'inspections.qr','read'),
            'history'=>$this->allows($policy,'inspections.execute','read'),
        ];
    }

    public function forAdmin(string $tenantId): array
    {
        abort_unless(PlanCatalog::authorized(), 403);
        return DB::transaction(fn () => $this->resolve($tenantId));
    }

    public function forCurrentTenant(): array
    {
        $permissions = app(TenantPermissions::class);
        if (!$permissions->roleAllows('dashboard.view')) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Permission denied.');
        }
        $tenantId = app(TenantContext::class)->id();
        // Commercial eligibility is not permission to manage billing.
        $result = DB::transaction(fn () => $this->resolve($tenantId));
        if (!$permissions->roleAllows('dashboard.view')) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Permission denied.');
        }
        $result['can_manage_billing'] = $result['can_manage_billing'] && $permissions->roleAllows('subscription.manage');
        // Do not expose plan pricing or raw grant metadata to tenant callers.
        unset($result['version'], $result['subscription']);
        return $result;
    }
}
