<?php

namespace App\Console\Commands;

use App\Services\Notifications\ReminderInbox;
use App\Services\Saas\{CommercialRules,SubscriptionPolicy};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RecoverReminder extends Command
{
    protected $signature = 'inspectra:notifications:recover {id?} {--confirm}';
    protected $description = 'List up to 50 terminal failures, or explicitly requeue one eligible failure once';

    public function handle(ReminderInbox $inbox): int
    {
        $id = $this->argument('id');
        if ($id===null) {
            foreach (DB::table('tenant_notifications')->where('mail_state','failed')->orderBy('id')->limit(50)
                ->get(['id','mail_requeued_at']) as $row) {
                $this->line($row->id.' '.($row->mail_requeued_at===null?'recoverable':'already requeued'));
            }
            return self::SUCCESS;
        }
        if (!$this->option('confirm') || config('inspectra-notifications.email')!==true) return self::INVALID;
        $row = DB::table('tenant_notifications')->where('id',$id)->first();
        if (!$row) return self::FAILURE;
        $ok = DB::transaction(function () use ($row,$inbox) {
            DB::table('tenants')->where('id',$row->tenant_id)->lockForUpdate()->first();
            $policy = app(SubscriptionPolicy::class)->forLockedQuota($row->tenant_id);
            $q = DB::table('tenant_notifications')->where('tenant_id',$row->tenant_id)->where('id',$row->id);
            $fresh = $q->lockForUpdate()->first();
            if (!$fresh || $fresh->mail_state!=='failed' || (int)$fresh->mail_attempts!==4 || $fresh->mail_requeued_at!==null) return false;
            $now = CommercialRules::now();
            $member = $inbox->eligible($fresh,$policy,$now,true);
            if (!$member?->email_verified_at || !filter_var($member->email,FILTER_VALIDATE_EMAIL)) return false;
            $q->update(['mail_state'=>'pending','mail_attempts'=>0,'mail_next_at'=>$now,'mail_requeued_at'=>$now]);
            return true;
        },3);
        $this->line($ok?'Requeued one reminder; no email sent by this command.':'Not eligible for recovery.');
        return $ok?self::SUCCESS:self::FAILURE;
    }
}
