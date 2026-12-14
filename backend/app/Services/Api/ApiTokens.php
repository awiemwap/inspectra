<?php
namespace App\Services\Api;

use App\Models\User;
use App\Services\Saas\SubscriptionPolicy;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\{Auth, DB, Hash, Schema};
use Illuminate\Support\Str;

final class ApiTokens
{
    public static function enabled(): void
    {
        if(config('inspectra-api.enabled')!==true) ApiFailure::fail(503,'api_disabled');
    }
    public static function secure(\Illuminate\Http\Request $request): void
    {
        if(app()->environment('production')&&!$request->isSecure()) ApiFailure::fail(403,'https_required');
    }
    public static function now(): string {return now('UTC')->format('Y-m-d H:i:s');}
    public static function credential(User $user): string {return hash('sha256',$user->getAuthPassword());}
    public static function revokeMembership(string $id): void
    {
        if(Schema::hasTable('mobile_api_tokens')) DB::table('mobile_api_tokens')->where('membership_id',$id)->whereNull('revoked_at')->update(['revoked_at'=>self::now()]);
    }
    public function login(array $input): array
    {
        self::enabled();
        $email=mb_strtolower(trim($input['email']));
        $matches=User::query()->whereRaw('LOWER(email) = ?',[$email])->limit(2)->get();
        $user=$matches->count()===1?$matches->first():null;
        if(!$user) { Hash::make($input['password']); ApiFailure::fail(401,'invalid_credentials'); }
        if(!Hash::check($input['password'],$user->getAuthPassword())) ApiFailure::fail(401,'invalid_credentials');
        if($user->requiresTrialVerification()&&!$user->email_verified_at) ApiFailure::fail(403,'email_verification_required');
        $fingerprint=self::credential($user);
        $guard=Auth::guard('web'); $previous=Auth::getDefaultDriver(); Auth::shouldUse('web');
        $context=app(TenantContext::class);
        try {
            return DB::transaction(function()use($user,$fingerprint,$input,$guard,$context){
                $fresh=User::query()->whereKey($user->id)->lockForUpdate()->first();
                if(!$fresh||!hash_equals($fingerprint,self::credential($fresh))) ApiFailure::fail(401,'invalid_credentials');
                if($fresh->requiresTrialVerification()&&!$fresh->email_verified_at) ApiFailure::fail(403,'email_verification_required');
                $guard->setUser($fresh);
                $query=DB::table('tenant_memberships as m')->join('tenants as t','t.id','=','m.tenant_id')
                    ->where('m.user_id',$fresh->id)->where('m.status','active')->where('t.status','active')
                    ->select('m.tenant_id','m.role','t.name')->orderBy('m.tenant_id');
                if(isset($input['tenant_id'])) $query->where('m.tenant_id',$input['tenant_id']);
                $rows=$query->limit(101)->get();
                if($rows->count()>100) ApiFailure::fail(409,'tenant_selection_required',['message'=>'Specify tenant_id.']);
                $eligible=[];
                foreach($rows as $r){
                    try {
                        $context->activate($fresh,$r->tenant_id);
                        $policy=app(SubscriptionPolicy::class)->forCurrentTenant();
                        if(app(SubscriptionPolicy::class)->allows($policy,'api.external','read')) $eligible[]=['id'=>$r->tenant_id,'name'=>$r->name,'role'=>$r->role];
                    } catch(\Illuminate\Auth\Access\AuthorizationException) {}
                    finally {$context->clear();}
                }
                if(!$eligible) ApiFailure::fail(403,'api_access_denied');
                if(count($eligible)>1) ApiFailure::fail(409,'tenant_selection_required',['tenants'=>$eligible]);
                $tenant=$eligible[0]['id'];
                $t=DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
                $m=DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('user_id',$fresh->id)->lockForUpdate()->first();
                if($t?->status!=='active'||$m?->status!=='active') ApiFailure::fail(403,'tenant_access_denied');
                $context->activate($fresh,$tenant);
                $policy=app(SubscriptionPolicy::class)->forLockedQuota($tenant);
                if(!app(SubscriptionPolicy::class)->allows($policy,'api.external','read')) ApiFailure::fail(403,'api_access_denied');
                $now=self::now();
                // Retire obsolete credentials/membership records before counting active devices.
                DB::table('mobile_api_tokens')->where('tenant_id',$tenant)->where('user_id',$fresh->id)->whereNull('revoked_at')
                    ->where(fn($q)=>$q->where('credential_hash','<>',$fingerprint)->orWhere('membership_id','<>',$m->id)->orWhere('role','<>',$m->role))
                    ->update(['revoked_at'=>$now]);
                // A user row lock serializes issuance across devices.
                if(DB::table('mobile_api_tokens')->where('tenant_id',$tenant)->where('user_id',$fresh->id)->whereNull('revoked_at')->where('expires_at','>',$now)->count()>=10) ApiFailure::fail(409,'device_limit');
                $secret='inspectra_'.bin2hex(random_bytes(32));$id=(string)Str::ulid();
                $expires=now('UTC')->addDays(30)->format('Y-m-d H:i:s');
                DB::table('mobile_api_tokens')->insert(['id'=>$id,'user_id'=>$fresh->id,'tenant_id'=>$tenant,'membership_id'=>$m->id,'role'=>$m->role,'membership_updated_at'=>$m->updated_at,
                    'token_hash'=>hash('sha256',$secret),'credential_hash'=>$fingerprint,'device_name'=>$input['device_name'],'created_at'=>$now,'expires_at'=>$expires]);
                return ['token_type'=>'Bearer','access_token'=>$secret,'token_id'=>$id,'expires_at'=>str_replace(' ','T',$expires).'Z','tenant'=>['id'=>$tenant,'name'=>$t->name,'role'=>$m->role],'user'=>['id'=>$fresh->id,'name'=>$fresh->name,'email'=>$fresh->email]];
            },3);
        } finally {$context->clear();$guard->forgetUser();Auth::shouldUse($previous);}
    }
}
