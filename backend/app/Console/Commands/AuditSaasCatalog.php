<?php

namespace App\Console\Commands;

use App\Services\Saas\PlanCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Operator-only CLI, read-only, outputs aggregate errors rather than metadata. */
final class AuditSaasCatalog extends Command
{
    protected $signature = 'inspectra:audit-saas-catalog';
    protected $description = 'Read-only commercial catalog version and audit-chain integrity checks';

    private function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (!array_is_list($value)) {
            ksort($value);
        }
        return array_map(fn ($v) => $this->canonical($v), $value);
    }

    private function same(mixed $left, mixed $right): bool
    {
        return $this->canonical($left) === $this->canonical($right);
    }

    private function decode(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }
        $value = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($value)) {
            throw new \UnexpectedValueException('Invalid snapshot.');
        }
        return $value;
    }

    private function validVersion(object $row): bool
    {
        $catalog = app(PlanCatalog::class);
        $current = $catalog->snapshot($row);
        $previous = null;
        $expected = 0;
        foreach (DB::table('subscription_plan_events')->where('plan_id', $row->plan_id)->where('version_id', $row->id)
            ->orderBy('edit_revision')->lazy(200) as $event) {
            $before = $this->decode($event->before_snapshot);
            $after = $this->decode($event->after_snapshot);
            if ($after === null || (int) $event->edit_revision !== $expected
                || ($after['id'] ?? null) !== (int) $row->id || ($after['plan_id'] ?? null) !== (int) $row->plan_id
                || ($after['version_number'] ?? null) !== (int) $row->version_number
                || ($after['registry_version'] ?? null) !== (int) $row->registry_version
                || ($after['edit_revision'] ?? null) !== $expected || trim((string) $event->reason) === '') {
                return false;
            }
            if ($expected === 0) {
                if (($after['status'] ?? null) !== 'draft' || ($after['published_at'] ?? null) !== null) {
                    return false;
                }
                if ((int) $row->version_number === 1) {
                    if ($event->action !== 'create' || $before !== null) {
                        return false;
                    }
                } else {
                    if ($event->action !== 'clone' || ($before['plan_id'] ?? null) !== (int) $row->plan_id
                        || ($before['status'] ?? null) !== 'published' || !is_int($before['id'] ?? null)
                        || ($before['version_number'] ?? PHP_INT_MAX) >= (int) $row->version_number
                        || !$this->same($before['settings'] ?? null, $after['settings'] ?? null)) {
                        return false;
                    }
                    $source = DB::table('subscription_plan_versions')->where('plan_id', $row->plan_id)
                        ->where('id', $before['id'])->first();
                    if (!$source || !$this->same($catalog->snapshot($source), $before)) {
                        return false;
                    }
                }
            } else {
                if (!$this->same($before, $previous) || ($previous['status'] ?? null) !== 'draft') {
                    return false;
                }
                if ($event->action === 'save') {
                    if (($after['status'] ?? null) !== 'draft' || ($after['published_at'] ?? null) !== null) {
                        return false;
                    }
                } elseif ($event->action === 'publish') {
                    if (($after['status'] ?? null) !== 'published' || !is_string($after['published_at'] ?? null)
                        || !$this->same($before['settings'] ?? null, $after['settings'] ?? null)) {
                        return false;
                    }
                } else {
                    return false;
                }
            }
            $previous = $after;
            $expected++;
        }

        return $expected === (int) $row->edit_revision + 1 && $this->same($previous, $current);
    }

    public function handle(): int
    {
        foreach (['subscription_plans', 'subscription_plan_versions', 'subscription_plan_events'] as $table) {
            if (!Schema::hasTable($table)) {
                $this->error('Catalog migration required.');
                return self::FAILURE;
            }
        }
        $bad = 0;
        $plans = 0;
        $versions = 0;
        // Operator should pause catalog writes during audit to avoid a moving target.
        foreach (DB::table('subscription_plans')->lazyById(100) as $plan) {
            $plans++;
            $stats = DB::table('subscription_plan_versions')->where('plan_id', $plan->id)
                ->selectRaw('COUNT(*) AS n, MIN(version_number) AS lo, MAX(version_number) AS hi')->first();
            if ((int) $stats->n < 1 || (int) $stats->lo !== 1 || (int) $stats->hi !== (int) $stats->n) {
                $bad++;
            }
            $drafts = DB::table('subscription_plan_versions')->where('plan_id', $plan->id)->where('status', 'draft')->get(['version_number']);
            if ($drafts->count() > 1 || ($drafts->count() === 1 && (int) $drafts->first()->version_number !== (int) $stats->hi)) {
                $bad++;
            }
        }
        foreach (DB::table('subscription_plan_versions')->lazyById(100) as $row) {
            $versions++;
            try {
                if (!$this->validVersion($row)) {
                    $bad++;
                }
            } catch (\Throwable) {
                $bad++;
            }
        }
        $bad += DB::table('subscription_plan_events as e')->whereNotExists(fn ($q) => $q->selectRaw('1')
            ->from('subscription_plan_versions as v')->whereColumn('v.id', 'e.version_id')->whereColumn('v.plan_id', 'e.plan_id'))->count();
        $bad += DB::table('subscription_plan_versions as v')->whereNotExists(fn ($q) => $q->selectRaw('1')
            ->from('subscription_plans as p')->whereColumn('p.id', 'v.plan_id'))->count();

        $this->line('Catalog plans: '.$plans.' | versions: '.$versions);
        $this->info('Total anomalies: '.$bad);

        return $bad === 0 ? self::SUCCESS : self::FAILURE;
    }
}
