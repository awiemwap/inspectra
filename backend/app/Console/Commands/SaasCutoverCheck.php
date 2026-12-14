<?php
namespace App\Console\Commands;
use App\Services\Saas\{SubscriptionPolicy,StorageQuota};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class SaasCutoverCheck extends Command
{
    protected $signature='inspectra:check-saas-cutover';
    protected $description='Read-only readiness check; never enables enforcement';
    public function handle(): int
    {
        if ($this->call('inspectra:audit-saas-catalog')!==0 || $this->call('inspectra:audit-saas-subscriptions')!==0) return self::FAILURE;
        $blocked=0;
        foreach(DB::table('tenants')->where('status','active')->orderBy('id')->lazyById(100) as $tenant) {
            try {
                $p=DB::transaction(fn()=>app(SubscriptionPolicy::class)->forLockedQuota($tenant->id));
                $used=app(StorageQuota::class)->used($tenant->id);
                if (!$p['can_read'] || !$p['features']['dashboard.basic']) {$this->warn($tenant->id.' '.$p['state']);$blocked++;}
                foreach (['users.max'=>'tenant_memberships','locations.max'=>'sites','assets.max'=>'assets','templates.max'=>'inspection_templates','storage.bytes'=>null] as $key=>$table) {
                    $query=$table===null?null:DB::table($table)->where('tenant_id',$tenant->id);
                    if($key==='users.max')$query->where('status','active');
                    $count=$query?$query->count():$used;if($key==='users.max')$count+=app(\App\Services\Saas\SeatCapacity::class)->reserved($tenant->id);$q=$p['quotas'][$key];
                    if($q['mode']==='limited' && $count>$q['limit'])$this->warn($tenant->id.' '.$key.' over quota');
                }
            } catch(\Throwable $e) {$this->error($tenant->id.' invalid usage or subscription');$blocked++;}
        }
        $this->info('Blocked active tenants: '.$blocked);
        return $blocked===0?self::SUCCESS:self::FAILURE;
    }
}
