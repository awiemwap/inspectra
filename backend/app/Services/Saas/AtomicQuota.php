<?php

namespace App\Services\Saas;

use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tenant row is the serialization point shared with subscription/grant writers.
 * No cached usage and no client-controlled table, tenant or delta.
 * Only use for current application model writes, never as an authorization grant.
 */
final class AtomicQuota
{
    private const RESOURCES = [
        'locations.max' => ['sites', 'assets.core'],
        'assets.max' => ['assets', 'assets.core'],
        'templates.max' => ['inspection_templates', 'inspections.templates'],
    ];

    public static function enabled(): bool
    {
        return config('inspectra-commercial.quota_enforce', false) !== false;
    }

    private function lockedTenant(string $tenant): void
    {
        if (!DB::table('tenants')->where('id', $tenant)->lockForUpdate()->first()) {
            throw new AuthorizationException();
        }
    }

    private function policy(string $tenant, ?string $feature): array
    {
        $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
        if (!$policy['can_write'] || ($feature !== null && !($policy['features'][$feature] ?? false))) {
            throw new AuthorizationException('Commercial access denied.');
        }
        return $policy;
    }

    private function capacity(string $tenant, string $key, string $table, array $policy): void
    {
        if ($key === 'users.max') { app(SeatCapacity::class)->assertAvailable($tenant,$policy); return; }
        $quota = $policy['quotas'][$key];
        if ($quota['mode'] === 'unlimited') return;
        $limit = $quota['limit'];
        if ($limit > 0) {
            // Locking reads see committed rows even inside an older MariaDB RR snapshot.
            // Keyset batches avoid buffering all retained records or trusting a stale COUNT.
            $used = 0;
            $last = null;
            do {
                $query = DB::table($table)->where('tenant_id', $tenant);
                if ($key === 'users.max') $query->where('status', 'active');
                if ($last !== null) $query->where('id', '>', $last);
                $ids = $query->orderBy('id')->limit(min(500, $limit - $used))
                    ->lockForUpdate()->pluck('id');
                $used += $ids->count();
                $last = $ids->last();
            } while ($ids->isNotEmpty() && $used < $limit);
            if ($used < $limit) return;
        }
        throw ValidationException::withMessages(['quota' => __('inspectra-ui.saas_quota_exceeded', [
            'resource' => __(SaasRegistry::QUOTAS[$key]), 'limit' => $limit,
        ])]);
    }

    public function createResource(Model $record, string $key, callable $write): bool
    {
        [$table, $feature] = self::RESOURCES[$key] ?? throw new \LogicException('Unknown resource quota.');
        if ($record->getTable() !== $table || $record->exists || $record->getConnection() !== DB::connection()) {
            throw new \LogicException('Invalid quota write.');
        }
        $tenant = app(TenantContext::class)->id();
        return DB::transaction(function () use ($record, $tenant, $key, $table, $feature, $write) {
            $this->lockedTenant($tenant);
            $actor = auth()->id();
            $membership = DB::table('tenant_memberships')->where('tenant_id', $tenant)
                ->where('user_id', $actor)->where('status', 'active')->lockForUpdate()->first();
            if (!$membership || !in_array($membership->role, ['owner', 'admin', 'supervisor'], true)
                || ($record->tenant_id !== null && (string) $record->tenant_id !== $tenant)) {
                throw new AuthorizationException();
            }
            $this->capacity($tenant, $key, $table, $this->policy($tenant, $feature));
            // Explicitly bind even when the caller suppresses Eloquent events.
            $record->tenant_id = $tenant;
            return $write();
        });
    }

    public function saveMembership(Model $record, callable $write): bool
    {
        if ($record->getTable() !== 'tenant_memberships' || $record->getConnection() !== DB::connection()) {
            throw new \LogicException('Invalid membership quota write.');
        }
        $tenant = (string) $record->tenant_id;
        return DB::transaction(function () use ($record, $tenant, $write) {
            // Existing membership write path is platform-admin only. Keep catalog lock order.
            $actor = auth()->id();
            if (!$actor || User::query()->whereKey($actor)->lockForUpdate()->first()?->is_super_admin !== true) {
                throw new AuthorizationException();
            }
            $this->lockedTenant($tenant);
            $attributes = $record->getAttributes();
            $previous = null;
            if ($record->exists) {
                $previous = DB::table('tenant_memberships')->where('id', $record->getKey())
                    ->where('tenant_id', $tenant)->lockForUpdate()->first();
                if (!$previous || (string) $record->getRawOriginal('tenant_id') !== $tenant
                    || (string) $previous->user_id !== (string) $record->user_id
                    || $record->isDirty('id')) {
                    throw new AuthorizationException();
                }
            }
            $activating = (!$previous || $previous->status !== 'active')
                && (!$record->exists || $record->isDirty('status'))
                && ($attributes['status'] ?? null) === 'active';
            if ($activating) {
                $this->capacity($tenant, 'users.max', 'tenant_memberships', $this->policy($tenant, null));
            }
            return $write();
        });
    }
}
