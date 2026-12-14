<?php

namespace App\Console\Commands;

use App\Services\Saas\{CommercialRules,OwnerMembers};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class InvitationStatus extends Command
{
    protected $signature = 'inspectra:invitations:status';
    protected $description = 'Read-only invitation/reserved-seat integrity summary (no email or token output)';

    public function handle(): int
    {
        $now = CommercialRules::now();
        $rows = DB::table('tenant_member_invitations');
        $live = (clone $rows)->where('status','pending')->where('expires_at','>',$now);
        $invalid = (clone $rows)->where(function ($q) {
            $q->whereNotIn('status',['pending','accepted','cancelled'])
                ->orWhereNotIn('role',OwnerMembers::ROLES)
                ->orWhereNotIn('mail_state',['pending','sent','failed'])
                ->orWhereColumn('expires_at','<=','created_at')
                ->orWhereRaw('LENGTH(token_hash) <> 64')
                ->orWhereColumn('last_attempt_at','<','created_at')
                ->orWhereColumn('last_attempt_at','>=','expires_at')
                ->orWhere(fn ($x)=>$x->where('status','accepted')->where(fn ($y)=>$y->whereNull('accepted_at')->orWhereNull('accepted_by')->orWhereNotNull('cancelled_at')))
                ->orWhere(fn ($x)=>$x->where('status','<>','accepted')->where(fn ($y)=>$y->whereNotNull('accepted_at')->orWhereNotNull('accepted_by')))
                ->orWhere(fn ($x)=>$x->where('status','cancelled')->whereNull('cancelled_at'))
                ->orWhere(fn ($x)=>$x->where('status','<>','cancelled')->whereNotNull('cancelled_at'));
        })->count();
        $duplicates = DB::query()->fromSub((clone $live)->select('tenant_id','email')->groupBy('tenant_id','email')->havingRaw('COUNT(*) > 1'),'duplicate_invites')->count();
        $this->line('Reserved seats: '.$live->count());
        $this->line('Expired pending: '.(clone $rows)->where('status','pending')->where('expires_at','<=',$now)->count());
        $this->line('Accepted: '.(clone $rows)->where('status','accepted')->count());
        $this->line('Cancelled: '.(clone $rows)->where('status','cancelled')->count());
        $this->line('Live mail failures: '.(clone $live)->where('mail_state','failed')->count());
        $this->line('Invalid invitation rows: '.$invalid);
        $this->line('Duplicate live invitations: '.$duplicates);
        return $invalid || $duplicates ? self::FAILURE : self::SUCCESS;
    }
}
