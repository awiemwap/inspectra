<?php

namespace App\Services\Saas;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Active members plus unexpired pending invitations. Caller holds tenant lock for writes. */
final class SeatCapacity
{
    public function reservations(string $tenant, ?string $exclude = null)
    {
        return DB::table('tenant_member_invitations')->where('tenant_id',$tenant)
            ->where('status','pending')->where('expires_at','>',CommercialRules::now())
            ->when($exclude !== null, fn ($q) => $q->where('id','<>',$exclude));
    }

    public function reserved(string $tenant): int
    {
        return $this->reservations($tenant)->count();
    }

    public function assertAvailable(string $tenant, array $policy, ?string $exclude = null): void
    {
        if (DB::transactionLevel() < 1) throw new \LogicException('Seat transaction required.');
        $quota = $policy['quotas']['users.max'];
        if ($quota['mode'] === 'unlimited') return;
        $limit = $quota['limit'];
        $used = 0;
        foreach ([
            DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('status','active'),
            $this->reservations($tenant,$exclude),
        ] as $base) {
            $last = null;
            while ($used < $limit) {
                $ids = (clone $base)->when($last !== null, fn ($q) => $q->where('id','>',$last))
                    ->orderBy('id')->limit(min(500,$limit-$used))->lockForUpdate()->pluck('id');
                $used += $ids->count();
                if ($ids->isEmpty()) break;
                $last = $ids->last();
            }
            if ($used >= $limit) break;
        }
        if ($used >= $limit) throw ValidationException::withMessages(['quota'=>__('inspectra-ui.saas_quota_exceeded',[
            'resource'=>__('inspectra-ui.saas_q_users'),'limit'=>$limit,
        ])]);
    }
}
