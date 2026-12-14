<?php
namespace App\Services\Saas;

use App\Tenancy\TenantContext;
use App\Tenancy\TenantPermissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Logical payload bytes, not database or filesystem overhead. */
final class StorageQuota
{
    public static function enabled(): bool { return app(\App\Services\Api\ApiContext::class)->active() || config('inspectra-commercial.storage_enforce', false) === true; }

    public function lock(string $tenant): void
    {
        if (DB::transactionLevel() < 1 || app(TenantContext::class)->id() !== $tenant
            || !DB::table('tenants')->where('id', $tenant)->lockForUpdate()->first()
            || !DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('user_id',auth()->id())->where('status','active')->lockForUpdate()->first()) throw new AuthorizationException();
    }

    public static function imageBytes(?string $json): int
    {
        if ($json === null) return 0;
        $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($value) || !array_key_exists('data', $value)) return 0;
        if (!is_string($value['data']) || ($raw = base64_decode($value['data'], true)) === false
            || ($value['bytes'] ?? null) !== strlen($raw)) throw new \UnexpectedValueException('Invalid evidence size.');
        return strlen($raw);
    }

    public function used(string $tenant, bool $lock = false): int
    {
        $total = 0;
        foreach (['inspection_answers' => 'value', 'work_order_evidence' => 'bytes', 'tenant_branding_assets' => 'metadata', 'safety_patrol_checks' => 'photo_bytes', 'offline_field_reports' => 'photo_bytes'] as $table => $column) {
            $q = DB::table($table)->where('tenant_id', $tenant);
            if ($lock) $q->lockForUpdate();
            foreach ($q->select($column)->cursor() as $row) {
                $n = match ($table) {
                    'inspection_answers' => self::imageBytes($row->value),
                    'work_order_evidence' => (int) $row->bytes,
                    'safety_patrol_checks', 'offline_field_reports' => (int) $row->photo_bytes,
                    default => (int) (json_decode($row->metadata ?? 'null', true, 512, JSON_THROW_ON_ERROR)['size'] ?? 0),
                };
                if ($n < 0 || $n > SaasRegistry::MAX_LIMIT - $total) throw new \UnexpectedValueException('Invalid storage usage.');
                $total += $n;
            }
        }
        return $total;
    }

    public function check(string $tenant, int $old, int $new, string $feature): void
    {
        if (!self::enabled()) return;
        $this->lock($tenant);
        $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
        if (!$policy['can_write'] || !($policy['features'][$feature] ?? false)) throw new AuthorizationException();
        $quota = $policy['quotas']['storage.bytes'];
        if ($new <= $old || $quota['mode'] === 'unlimited') return;
        if ($new - $old > $quota['limit'] - $this->used($tenant, true)) {
            throw ValidationException::withMessages(['quota' => __('inspectra-ui.saas_quota_exceeded', ['resource'=>__(SaasRegistry::QUOTAS['storage.bytes']), 'limit'=>$quota['limit']])]);
        }
    }
}
