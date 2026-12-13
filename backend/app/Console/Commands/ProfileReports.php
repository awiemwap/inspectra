<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DashboardKpi;
use App\Services\ReportExportService;
use App\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * LOCAL operator tool ONLY, explicit test-data acknowledgement. No web
 * endpoint or data rows/evidence output. Authenticated tenant membership
 * is checked for the selected test manager. No DDL or data mutation.
 */
final class ProfileReports extends Command
{
    protected $signature = 'inspectra:profile-reports
        {--tenant= : Test tenant ULID}
        {--user= : Active test manager user ID}
        {--from= : UTC inclusive start date}
        {--to= : UTC inclusive end date}
        {--area= : Optional test area ULID}
        {--level=area : site, building, floor or area}
        {--explain : Show aggregate query plans without bound values}
        {--confirm-test-data : Acknowledge the selected tenant contains only test data}';

    protected $description = 'Profile authorized report queries using local/disposable test data';

    public function handle(): int
    {
        if (!app()->environment('local', 'testing') || !$this->option('confirm-test-data')) {
            $this->error('Local/testing environment and --confirm-test-data required.');
            return self::FAILURE;
        }
        $tenant = $this->option('tenant');
        $id = $this->option('user');
        if (!is_string($tenant) || !preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i', $tenant)
            || !is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            $this->error('Specify --tenant and --user for an existing authorized test manager.');
            return self::FAILURE;
        }
        $context = app(TenantContext::class);
        $context->clear();
        $connection = DB::connection();
        $connection->flushQueryLog();

        try {
            $user = User::query()->findOrFail((int) $id);
            auth()->setUser($user);
            $context->activate($user, $tenant);
            app(DashboardKpi::class)->authorize();
            $connection->enableQueryLog();
            $start = hrtime(true);
            try {
                $document = app(ReportExportService::class)->document(
                    $this->option('from') ?? now('UTC')->startOfMonth()->toDateString(),
                    $this->option('to') ?? now('UTC')->toDateString(),
                    $this->option('area') ?? '', 'all', $this->option('level')
                );
                $elapsed = (hrtime(true) - $start) / 1_000_000;
                $queries = $connection->getQueryLog();
            } finally {
                $connection->disableQueryLog();
                $connection->flushQueryLog();
            }
            $this->info(sprintf('Driver: %s | queries: %d | elapsed: %.1f ms | report rows: %d',
                $connection->getDriverName(), count($queries), $elapsed, count($document['rows'])));
            if ($this->option('explain')) {
                $prefix = $connection->getDriverName() === 'sqlite' ? 'EXPLAIN QUERY PLAN ' : 'EXPLAIN ';
                $number = 0;
                foreach ($queries as $query) {
                    $sql = $query['query'];
                    if (!preg_match('/^\s*(select|with)\b/i', $sql)
                        || !preg_match('/\b(inspection_tasks|corrective_findings|work_order_items|assets)\b/i', $sql)) {
                        continue;
                    }
                    app(DashboardKpi::class)->authorize();
                    $plan = $connection->select($prefix.$sql, $query['bindings'], false);
                    $this->line('Aggregate query '.(++$number).' | '.round((float) $query['time'], 2).' ms');
                    foreach ($plan as $step) {
                        // EXPLAIN metadata only, never source rows/parameters.
                        $this->line(json_encode($step, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                    }
                }
            }
            $this->comment('Record representative data volume, latency and execution plans; no PASS threshold assumed.');
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            // Avoid SQL exception messages containing values or credentials.
            $this->error('Report profile failed: '.class_basename($exception).'. Check local configuration and authorization.');
            return self::FAILURE;
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
            $context->clear();
            auth()->forgetUser();
        }
    }
}
