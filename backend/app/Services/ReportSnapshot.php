<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Short-lived report read transaction. MySQL/MariaDB: next-transaction
 * REPEATABLE READ + READ ONLY; SQLite: ordinary transaction snapshot.
 * Never change session/global isolation; no transaction during encoding.
 */
final class ReportSnapshot
{
    public function capture(Closure $read): mixed
    {
        $connection = DB::connection();
        // A nested transaction cannot establish its own isolation level.
        abort_unless($connection->transactionLevel() === 0, 409, __('inspectra-ui.exp_snapshot_busy'));
        $driver = $connection->getDriverName();
        abort_unless(in_array($driver, ['mysql', 'mariadb', 'sqlite'], true), 503, __('inspectra-ui.exp_snapshot_unavailable'));

        if ($driver !== 'sqlite') {
            // Applies only to the next transaction, on the primary connection.
            // Fail closed if the DB rejects this isolation combination.
            $connection->unprepared('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        }

        return $connection->transaction(static fn () => $read(), 1);
    }
}
