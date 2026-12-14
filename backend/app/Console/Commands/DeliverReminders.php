<?php

namespace App\Console\Commands;

use App\Services\Notifications\ReminderDelivery;
use App\Services\Saas\CommercialRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class DeliverReminders extends Command
{
    protected $signature = 'inspectra:notifications:deliver {--limit=50}';
    protected $description = 'Deliver pending reminder emails with bounded retry';

    public function handle(ReminderDelivery $delivery): int
    {
        if (config('inspectra-notifications.email') !== true) {
            $this->info('Notification email disabled.');
            return self::SUCCESS;
        }
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>200]]);
        if ($limit === false) return self::INVALID;
        $counts = array_fill_keys(['sent','retry','failed','cancelled','skipped','errors'], 0);
        $rows = DB::table('tenant_notifications')->where('mail_state', 'pending')
            ->where('mail_next_at', '<=', CommercialRules::now())->orderBy('mail_next_at')->orderBy('id')->limit($limit)->get();
        foreach ($rows as $row) {
            try {
                $counts[$delivery->deliver($row->tenant_id, $row->id)]++;
            } catch (\Throwable $e) {
                $counts['errors']++;
                $this->error('Reminder delivery processing failed: '.$row->id);
            }
        }
        foreach ($counts as $kind => $count) $this->line($kind.': '.$count);
        return $counts['failed'] || $counts['retry'] || $counts['errors'] ? self::FAILURE : self::SUCCESS;
    }
}
