<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Authenticated encrypted applied-filter scope. No identity or report data
 * trusted from the browser. Token is short-lived, bound to actor and tenant;
 * authorization is freshly checked when issuing and consuming it.
 */
final class ReportExportToken
{
    private const TTL_SECONDS = 900;
    private const MAX_TOKEN_BYTES = 4096;

    public function issue(array $filters, array $selection): array
    {
        $foundation = app(DashboardKpi::class);
        $tenant = $foundation->authorize();
        $actor = (string) auth()->id();
        $validated = app(ReportFilters::class)->validate(
            $filters['from'], $filters['to'], $filters['area'],
            $selection['report_type'], $selection['location_level']
        );
        abort_unless($foundation->authorize() === $tenant && (string) auth()->id() === $actor, 403);
        $scope = [
            'version' => 1,
            'tenant' => $tenant,
            'actor' => $actor,
            'expires' => now('UTC')->timestamp + self::TTL_SECONDS,
            'from' => $validated['from'],
            'to' => $validated['to'],
            'area' => $validated['area'],
            'type' => $validated['report_type'],
            'level' => $validated['location_level'],
        ];

        return [
            'tenant' => $tenant,
            'token' => Crypt::encryptString(json_encode($scope, JSON_THROW_ON_ERROR)),
        ];
    }

    public function consume(mixed $token): array
    {
        $foundation = app(DashboardKpi::class);
        $tenant = $foundation->authorize();
        $actor = (string) auth()->id();
        abort_unless(is_string($token) && $token !== '' && strlen($token) <= self::MAX_TOKEN_BYTES, 403, __('inspectra-ui.exp_scope_invalid'));

        try {
            $scope = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
        } catch (DecryptException | \JsonException) {
            abort(403, __('inspectra-ui.exp_scope_invalid'));
        }
        abort_unless(is_array($scope) && ($scope['version'] ?? null) === 1
            && ($scope['tenant'] ?? null) === $tenant && ($scope['actor'] ?? null) === $actor
            && is_int($scope['expires'] ?? null)
            && $scope['expires'] > now('UTC')->timestamp
            && $scope['expires'] <= now('UTC')->timestamp + self::TTL_SECONDS
            && is_string($scope['from'] ?? null) && is_string($scope['to'] ?? null)
            && is_string($scope['area'] ?? null) && is_string($scope['type'] ?? null)
            && is_string($scope['level'] ?? null), 403, __('inspectra-ui.exp_scope_invalid'));

        $filters = app(ReportFilters::class)->validate(
            $scope['from'], $scope['to'], $scope['area'], $scope['type'], $scope['level']
        );
        abort_unless($foundation->authorize() === $tenant && (string) auth()->id() === $actor, 403);

        return $filters;
    }
}
