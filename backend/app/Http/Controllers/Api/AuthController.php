<?php
namespace App\Http\Controllers\Api;

use App\Services\Api\{ApiContext,ApiTokens,ApiFailure};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AuthController
{
    public function login(Request $r): \Illuminate\Http\JsonResponse
    {
        ApiTokens::enabled();ApiTokens::secure($r);
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $d=validator($r->json()->all(),['email'=>'required|string|email|max:254','password'=>'required|string|max:72','device_name'=>'required|string|max:80','tenant_id'=>'nullable|string|regex:/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i'])->validate();
        $key='inspectra-api:login:'.hash('sha256',mb_strtolower(trim($d['email'])));
        if(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key,5)) ApiFailure::fail(429,'rate_limited');
        \Illuminate\Support\Facades\RateLimiter::hit($key,60);
        if(strlen($d['password'])>72) ApiFailure::fail(422,'validation_failed');
        return response()->json(['data'=>app(ApiTokens::class)->login($d)],200,['Cache-Control'=>'no-store, private']);
    }
    public function me(): array
    {
        $api=app(ApiContext::class);$token=$api->token();$policy=$api->policy();$user=auth()->user();
        $tenant=DB::table('tenants')->where('id',$token->tenant_id)->first();
        return ['data'=>['user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email],
            'tenant'=>['id'=>$tenant->id,'name'=>$tenant->name,'role'=>$token->role,'timezone'=>$tenant->timezone],
            'subscription'=>['state'=>$policy['state'],'can_read'=>$policy['can_read'],'can_write'=>$policy['can_write'],'features'=>$policy['features'],'quotas'=>$policy['quotas']],
            'token'=>['id'=>$token->id,'expires_at'=>str_replace(' ','T',$token->expires_at).'Z']]];
    }
    public function tenants(): array {return ['data'=>[$this->me()['data']['tenant']]];}
    public function devices(): array
    {
        $t=app(ApiContext::class)->token();
        $rows=DB::table('mobile_api_tokens')->where('tenant_id',$t->tenant_id)->where('user_id',$t->user_id)->whereNull('revoked_at')->where('expires_at','>',ApiTokens::now())->orderByDesc('created_at')->limit(10)->get(['id','device_name','created_at','expires_at']);
        return ['data'=>$rows->map(fn($x)=>['id'=>$x->id,'device_name'=>$x->device_name,'created_at'=>str_replace(' ','T',$x->created_at).'Z','expires_at'=>str_replace(' ','T',$x->expires_at).'Z','current'=>$x->id===$t->id])->all()];
    }
    public function revoke(string $device): array
    {
        $token=app(ApiContext::class)->token();
        $q=DB::table('mobile_api_tokens')->where('tenant_id',$token->tenant_id)->where('user_id',$token->user_id)->where('id',$device);
        if(!$q->exists()) ApiFailure::fail(404,'not_found');
        $q->whereNull('revoked_at')->update(['revoked_at'=>ApiTokens::now()]);
        return ['data'=>['revoked'=>true]];
    }
    public function logout(): array {return $this->revoke(app(ApiContext::class)->token()->id);}
    public function logoutAll(): array
    {
        $t=app(ApiContext::class)->token();
        DB::table('mobile_api_tokens')->where('tenant_id',$t->tenant_id)->where('user_id',$t->user_id)->whereNull('revoked_at')->update(['revoked_at'=>ApiTokens::now()]);
        return ['data'=>['revoked'=>true]];
    }
}
