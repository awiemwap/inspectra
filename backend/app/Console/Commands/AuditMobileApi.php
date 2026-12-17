<?php
namespace App\Console\Commands;

use App\Services\Api\ApiTokens;
use App\Enums\TenantRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema};

final class AuditMobileApi extends Command
{
    protected $signature='inspectra:audit-api';
    protected $description='Read-only mobile API token, grant and operation integrity audit';
    public function handle(): int
    {
        foreach(['mobile_api_tokens','mobile_api_checklist_grants','mobile_api_operations'] as $table) {
            if(!Schema::hasTable($table)){$this->error('Missing mobile API schema.');return self::FAILURE;}
        }
        $now=ApiTokens::now();$errors=0;$live=0;$expired=0;$revoked=0;$deniedMembership=0;
        foreach(DB::table('mobile_api_tokens')->orderBy('id')->lazyById(100) as $t){
            if(!preg_match('/\A[a-f0-9]{64}\z/',$t->token_hash)||!preg_match('/\A[a-f0-9]{64}\z/',$t->credential_hash)
                ||$t->expires_at<=$t->created_at||($t->revoked_at!==null&&$t->revoked_at<$t->created_at)||!in_array($t->role,array_map(fn(TenantRole $r)=>$r->value,TenantRole::cases()),true))$errors++;
            if($t->revoked_at!==null)$revoked++;
            elseif($t->expires_at<=$now)$expired++;
            else {
                $live++;
                if(!DB::table('tenant_memberships')->where('id',$t->membership_id)->where('tenant_id',$t->tenant_id)->where('user_id',$t->user_id)->where('role',$t->role)->where('status','active')->exists())$deniedMembership++;
            }
        }
        foreach(DB::table('mobile_api_checklist_grants as g')->leftJoin('mobile_api_tokens as t',fn($j)=>$j->on('g.token_id','=','t.id')->on('g.tenant_id','=','t.tenant_id'))->leftJoin('inspection_executions as e',fn($j)=>$j->on('g.execution_id','=','e.id')->on('g.tenant_id','=','e.tenant_id'))->select('g.expires_at','t.expires_at as token_expiry','t.user_id','e.inspector_id')->orderBy('g.token_id')->cursor() as $g){
            if(!$g->token_expiry||$g->expires_at>$g->token_expiry||(int)$g->user_id!==(int)$g->inspector_id)$errors++;
        }
        $operations=0;
        foreach(DB::table('mobile_api_operations')->orderBy('id')->lazyById(200) as $o){
            $operations++;
            try {
                $d=json_decode($o->response,true,32,JSON_THROW_ON_ERROR);
                if(!is_array($d)||!preg_match('/\A[a-f0-9]{64}\z/',$o->payload_hash)||!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/',$o->operation_id)||!in_array($o->action,['start','draft','evidence','submit','patrol_start','patrol_check','patrol_finish','followup.repair','followup.reinspect'],true))$errors++;
            }catch(\Throwable){$errors++;}
        }
        $this->line("Live tokens: $live; Expired: $expired; Revoked: $revoked; Membership denied: $deniedMembership; Operations: $operations; Errors: $errors");
        return $errors===0?self::SUCCESS:self::FAILURE;
    }
}
