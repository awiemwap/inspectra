<?php

namespace App\Services\Notifications;

use App\Services\Saas\{CommercialRules, SubscriptionPolicy};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Mail};

final class ReminderDelivery
{
    public function deliver(string $tenant, string $id): string
    {
        if (config('inspectra-notifications.email') !== true) return 'skipped';
        // No automatic transaction retry across an external mail send.
        return DB::transaction(function () use ($tenant, $id) {
            DB::table('tenants')->where('id', $tenant)->lockForUpdate()->first();
            $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
            $query = DB::table('tenant_notifications')->where('tenant_id', $tenant)->where('id', $id);
            $row = $query->lockForUpdate()->first();
            $now = CommercialRules::now();
            if (!$row || $row->mail_state !== 'pending' || !$row->mail_next_at || $row->mail_next_at > $now) return 'skipped';
            $member = app(ReminderInbox::class)->eligible($row, $policy, $now, true);
            if (!$member?->email_verified_at || !filter_var($member->email, FILTER_VALIDATE_EMAIL)) {
                $query->update(['mail_state'=>'cancelled', 'mail_next_at'=>null]);
                return 'cancelled';
            }
            $attempt = (int) $row->mail_attempts + 1;
            try {
                // No tenant name, task ID, credential, or user-supplied content in the message.
                // Bilingual generic body; full details remain inside the authorized inbox.
                $sent = Mail::raw(__('inspectra-ui.reminder_mail_body', [], 'id')."\n\n".__('inspectra-ui.reminder_mail_body', [], 'en'),
                    fn ($message) => $message->to($member->email)->subject('INSPECTRA'));
                if ($sent === null) throw new \RuntimeException('Mail transport did not accept the message.');
            } catch (\Throwable $e) {
                // Do not persist/report transport exception text: it may contain addresses or credentials.
                $minutes = [1=>5, 2=>15, 3=>60][$attempt] ?? null;
                $query->update(['mail_attempts'=>$attempt, 'mail_state'=>$minutes === null ? 'failed' : 'pending',
                    'mail_next_at'=>$minutes === null ? null : CarbonImmutable::parse($now, 'UTC')->addMinutes($minutes)->format(CommercialRules::FORMAT)]);
                return $minutes === null ? 'failed' : 'retry';
            }
            $query->update(['mail_attempts'=>$attempt, 'mail_state'=>'sent', 'mail_next_at'=>null, 'mail_sent_at'=>CommercialRules::now()]);
            return 'sent';
        });
    }
}
