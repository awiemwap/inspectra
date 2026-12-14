<?php
namespace App\Services\Saas;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
final class UsageSnapshot
{
    private function measure(string $tenant, array $policy): array
    {
        $rows = [];
        foreach (['users.max'=>'tenant_memberships','locations.max'=>'sites','assets.max'=>'assets','templates.max'=>'inspection_templates','storage.bytes'=>null] as $key=>$table) {
            $q = $table === null ? null : DB::table($table)->where('tenant_id',$tenant);
            if ($key === 'users.max') $q->where('status','active');
            $used = $q ? $q->count() : app(StorageQuota::class)->used($tenant);
            $reserved = $key==='users.max' ? app(SeatCapacity::class)->reserved($tenant) : 0;
            $used += $reserved;
            $limit = $policy['quotas'][$key];
            $rows[] = ['label'=>__(SaasRegistry::QUOTAS[$key]),'used'=>$used,'reserved'=>$reserved,'limit'=>$limit['mode']==='unlimited'?null:$limit['limit']];
        }
        return ['state'=>$policy['state'],'rows'=>$rows];
    }
    public function current(): array
    {
        $policy = app(SubscriptionPolicy::class)->forCurrentTenant();
        return $this->measure(app(TenantContext::class)->id(),$policy);
    }
    public function admin(string $tenant): array
    {
        return $this->measure($tenant,app(SubscriptionPolicy::class)->forAdmin($tenant));
    }
}
