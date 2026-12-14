<?php
namespace App\Services\Api;

use App\Tenancy\TenantContext;
use App\Services\Saas\SubscriptionPolicy;
use Illuminate\Support\Facades\DB;

/** Request-scoped bearer context, never a client-provided role or session grant. */
final class ApiContext
{
    private ?object $token=null;
    private array $policy=[];
    public function activate(object $token,array $policy): void {$this->token=$token;$this->policy=$policy;}
    public function clear(): void {$this->token=null;$this->policy=[];}
    public function active(): bool {return $this->token!==null;}
    public function token(): object {return $this->token??throw new ApiFailure(401,'unauthenticated');}
    public function policy(): array {return $this->policy;}
    public function authorize(string $feature,string $operation='read'): void
    {
        if(!$this->active()||!app(SubscriptionPolicy::class)->allows($this->policy,$feature,$operation)) ApiFailure::fail(403,'feature_or_lifecycle_denied');
    }
    public function grant(string $execution): void
    {
        $t=$this->token();
        $time=now('UTC')->addMinutes(30)->format('Y-m-d H:i:s');
        DB::table('mobile_api_checklist_grants')->updateOrInsert(['token_id'=>$t->id,'execution_id'=>$execution],['tenant_id'=>$t->tenant_id,'expires_at'=>min($time,$t->expires_at)]);
    }
    public function hasGrant(string $execution): bool
    {
        $t=$this->token();
        return $t->tenant_id===app(TenantContext::class)->id() && (int)$t->user_id===(int)auth()->id()
            && DB::table('mobile_api_checklist_grants')->where('tenant_id',$t->tenant_id)->where('token_id',$t->id)->where('execution_id',$execution)->where('expires_at','>',now('UTC')->format('Y-m-d H:i:s'))->exists();
    }
    public function forgetGrant(string $execution): void
    {
        $t=$this->token();DB::table('mobile_api_checklist_grants')->where('tenant_id',$t->tenant_id)->where('token_id',$t->id)->where('execution_id',$execution)->delete();
    }
}
