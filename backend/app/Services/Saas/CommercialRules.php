<?php

namespace App\Services\Saas;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Strict UTC and registry validation; independent of request timezone. */
final class CommercialRules
{
    public const FORMAT = 'Y-m-d H:i:s';
    public const KINDS = ['feature_override', 'quota_override', 'feature_addon', 'quota_addon'];

    public static function reject(string $field = 'subscription', string $message = 'inspectra-ui.saas_invalid'): never
    {
        throw ValidationException::withMessages([$field => __($message)]);
    }

    public static function now(): string
    {
        return CarbonImmutable::now('UTC')->format(self::FORMAT);
    }

    public static function date(mixed $value, string $field = 'dates'): string
    {
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $value)) {
            self::reject($field);
        }
        $date = \DateTimeImmutable::createFromFormat('!'.self::FORMAT, $value, new \DateTimeZone('UTC'));
        if (!$date || $date->format(self::FORMAT) !== $value) {
            self::reject($field);
        }
        return $value;
    }

    public static function window(mixed $start, mixed $end, mixed $grace = null): array
    {
        $start = self::date($start);
        $end = self::date($end);
        $grace = $grace === null ? $end : self::date($grace);
        if ($start >= $end || $end > $grace) {
            self::reject('dates');
        }
        return ['starts_at' => $start, 'ends_at' => $end, 'grace_ends_at' => $grace];
    }

    public static function number(mixed $n, int $max = SaasRegistry::MAX_LIMIT, string $field = 'amount'): int
    {
        if (is_string($n) && preg_match('/\A(?:0|[1-9][0-9]{0,15})\z/', $n)) {
            $n = (int) $n;
        }
        if (!is_int($n) || $n < 0 || $n > $max) {
            self::reject($field);
        }
        return $n;
    }

    public static function grant(mixed $kind, mixed $key, mixed $mode, mixed $amount, mixed $start, mixed $end): array
    {
        if (!in_array($kind, self::KINDS, true) || !is_string($key) || !is_string($mode)) {
            self::reject('grant');
        }
        $isFeature = str_starts_with($kind, 'feature_');
        if (!array_key_exists($key, $isFeature ? SaasRegistry::FEATURES : SaasRegistry::QUOTAS)) {
            self::reject('grant');
        }
        $modes = match ($kind) {
            'feature_override' => ['allow', 'deny'], 'feature_addon' => ['enable'],
            'quota_override' => ['limited', 'unlimited'], 'quota_addon' => ['increase'],
        };
        if (!in_array($mode, $modes, true)) {
            self::reject('grant');
        }
        if (in_array($mode, ['limited', 'increase'], true)) {
            $amount = self::number($amount);
            if ($mode === 'increase' && $amount === 0) {
                self::reject('amount');
            }
        } elseif ($amount !== null && $amount !== '') {
            self::reject('amount');
        } else {
            $amount = null;
        }
        $window = self::window($start, $end);
        return ['kind' => $kind, 'registry_key' => $key, 'mode' => $mode, 'amount' => $amount,
            'starts_at' => $window['starts_at'], 'ends_at' => $window['ends_at']];
    }

    public static function subscriptionSnapshot(object $row): array
    {
        $window = self::window($row->starts_at, $row->ends_at, $row->grace_ends_at);
        if (!in_array($row->base_state, ['trial', 'active'], true)
            || !in_array($row->state, [$row->base_state, 'suspended', 'archived'], true)
            || !in_array($row->source, ['legacy_assignment','self_registration','manual_payment'], true) || ($row->source === 'self_registration' && $row->base_state !== 'trial') || ($row->source === 'manual_payment' && $row->base_state !== 'active')) {
            self::reject();
        }
        return ['id' => (int) $row->id, 'tenant_id' => $row->tenant_id, 'plan_version_id' => (int) $row->plan_version_id,
            'state' => $row->state, 'base_state' => $row->base_state, 'source' => $row->source,
            'revision' => self::number($row->revision, 4294967295, 'revision')] + $window;
    }

    public static function grantSnapshot(object $row): array
    {
        return ['id' => (int) $row->id, 'tenant_id' => $row->tenant_id, 'subscription_id' => (int) $row->subscription_id]
            + self::grant($row->kind, $row->registry_key, $row->mode, $row->amount, $row->starts_at, $row->ends_at)
            + ['revoked_at' => $row->revoked_at === null ? null : self::date($row->revoked_at)];
    }

    public static function state(string $tenantStatus, ?array $sub, string $now): string
    {
        if ($tenantStatus !== 'active') return 'administratively_blocked';
        if ($sub === null) return 'unmapped';
        if (in_array($sub['state'], ['archived', 'suspended'], true)) return $sub['state'];
        if ($now < $sub['starts_at']) return 'pending';
        if ($now < $sub['ends_at']) return $sub['base_state'];
        if ($now < $sub['grace_ends_at']) return 'grace_period';
        return 'read_only';
    }

    public static function activeGrant(array $grant, string $now): bool
    {
        return $grant['starts_at'] <= $now && $now < $grant['ends_at']
            && ($grant['revoked_at'] === null || $now < $grant['revoked_at']);
    }

    public static function overlap(array $a, array $b): bool
    {
        $endA = min($a['ends_at'], $a['revoked_at'] ?? $a['ends_at']);
        $endB = min($b['ends_at'], $b['revoked_at'] ?? $b['ends_at']);
        return max($a['starts_at'], $b['starts_at']) < min($endA, $endB);
    }
}
