<?php

namespace App\Console\Commands;

use App\Services\Notifications\ReminderInbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class GenerateReminders extends Command
{
    protected $signature = 'inspectra:notifications:generate';
    protected $description = 'Generate idempotent tenant reminders (no email delivery)';

    public function handle(ReminderInbox $inbox): int
    {
        if (config('inspectra-notifications.generate') !== true) {
            $this->info('Notification generation disabled.');
            return self::SUCCESS;
        }
        $count = $errors = 0;
        foreach (DB::table('tenants')->where('status', 'active')->lazyById(100) as $tenant) {
            try {
                $count += $inbox->generateTenant($tenant->id);
            } catch (\Throwable $e) {
                $errors++;
                $this->error('Reminder generation failed for tenant '.$tenant->id);
            }
        }
        $this->info("Created: $count; Errors: $errors");
        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
