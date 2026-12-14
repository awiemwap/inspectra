<?php
namespace App\Services\Saas;

use App\Tenancy\TenantPermissions;
use Illuminate\Auth\Access\AuthorizationException;

/** Commercial checks never replace membership, role or record authorization. */
final class CommercialGate
{
    public function allows(?string $feature, string $operation): bool
    {
        if (!in_array($operation, ['read', 'write', 'export'], true)
            || ($feature !== null && !isset(SaasRegistry::FEATURES[$feature]))) return false;
        if (!app(TenantPermissions::class)->roleAllows('dashboard.view')) return false;
        $api=app(\App\Services\Api\ApiContext::class);
        if ($api->active()) {
            $policy=$api->policy();
            return ($policy['can_'.$operation] ?? false) === true && ($feature === null || ($policy['features'][$feature] ?? false) === true);
        }
        if (config('inspectra-commercial.enforce') === false) return true;
        $policy = app(SubscriptionPolicy::class)->forCurrentTenant();
        $key = 'can_'.$operation;
        return ($policy[$key] ?? false) === true
            && ($feature === null || ($policy['features'][$feature] ?? false) === true);
    }

    public function authorize(?string $feature, string $operation): void
    {
        if (!$this->allows($feature, $operation)) throw new AuthorizationException('Commercial access denied.');
    }
}
