<?php

namespace App\Console\Commands;

use App\Services\Saas\CommercialRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class NotificationStatus extends Command
{
    protected $signature = 'inspectra:notifications:status';
    protected $description = 'Read-only notification and email outbox status';

    public function handle(): int
    {
        $states = ['disabled','pending','sent','failed','cancelled'];
        $counts = DB::table('tenant_notifications')->selectRaw('mail_state, COUNT(*) AS total')->groupBy('mail_state')->pluck('total', 'mail_state');
        foreach ($states as $state) $this->line($state.': '.($counts[$state] ?? 0));
        $due = DB::table('tenant_notifications')->where('mail_state','pending')
            ->where('mail_next_at','<=',CommercialRules::now())->count();
        $invalid = DB::table('tenant_notifications')->where(function ($q) use ($states) {
            $q->whereNotIn('mail_state',$states)
                ->orWhereNotIn('kind',['trial_ending','trial_expired','inspection_overdue','work_order_overdue','inspection_escalated','work_order_escalated'])
                ->orWhere('mail_attempts','>',4)
                ->orWhere(fn ($x) => $x->where('mail_state','pending')->where(fn ($y) => $y->whereNull('mail_next_at')->orWhere('mail_attempts','>=',4)))
                ->orWhere(fn ($x) => $x->where('mail_state','<>','pending')->whereNotNull('mail_next_at'))
                ->orWhere(fn ($x) => $x->where('mail_state','sent')->where(fn ($y) => $y->whereNull('mail_sent_at')->orWhere('mail_attempts',0)))
                ->orWhere(fn ($x) => $x->where('mail_state','<>','sent')->whereNotNull('mail_sent_at'))
                ->orWhere(fn ($x) => $x->where('mail_state','failed')->where('mail_attempts','<>',4));
        })->count();
        $this->line('Due for delivery: '.$due);
        $this->line('Requeued once: '.DB::table('tenant_notifications')->whereNotNull('mail_requeued_at')->count());
        $this->line('Invalid outbox rows: '.$invalid);
        return $invalid || ($counts['failed'] ?? 0) ? self::FAILURE : self::SUCCESS;
    }
}
