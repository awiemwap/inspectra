<?php
namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Api\{ApiContext,ApiFailure,ApiTokens,ApiTransactionRollback};
use App\Services\Saas\SubscriptionPolicy;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,RateLimiter};

final class MobileBearer
{
    public function handle(Request $request,Closure $next): mixed
    {
        ApiTokens::enabled();ApiTokens::secure($request);
        $header=$request->header('Authorization');
        if(!is_string($header)||!preg_match('/\ABearer (inspectra_[a-f0-9]{64})\z/i',$header,$m)) ApiFailure::fail(401,'unauthenticated');
        $hash=hash('sha256',$m[1]);
        $locator=DB::table('mobile_api_tokens')->where('token_hash',$hash)->first();
        if(!$locator) ApiFailure::fail(401,'unauthenticated');
        $key='inspectra-api:token:'.$locator->id;
        if(RateLimiter::tooManyAttempts($key,120)) ApiFailure::fail(429,'rate_limited');
        RateLimiter::hit($key,60);
        $guard=Auth::guard('web');$previous=Auth::getDefaultDriver();Auth::shouldUse('web');
        $context=app(TenantContext::class);$api=app(ApiContext::class);
        try {
            $response=DB::transaction(function()use($request,$next,$locator,$hash,$guard,$context,$api){
                $api->clear();$context->clear();$guard->forgetUser();
                $request->attributes->remove('inspectra.api.denial_audited');
                // Same ordering as issuance and commercial writers; retries handle legacy task-first lock order.
                $user=User::query()->whereKey($locator->user_id)->lockForUpdate()->first();
                $tenant=DB::table('tenants')->where('id',$locator->tenant_id)->lockForUpdate()->first();
                $membership=DB::table('tenant_memberships')->where('tenant_id',$locator->tenant_id)->where('user_id',$locator->user_id)->lockForUpdate()->first();
                $token=DB::table('mobile_api_tokens')->where('id',$locator->id)->where('token_hash',$hash)->lockForUpdate()->first();
                if(!$token||!$user||$token->revoked_at!==null||$token->expires_at<=ApiTokens::now()||!hash_equals($token->credential_hash,ApiTokens::credential($user))) ApiFailure::fail(401,'unauthenticated');
                $guard->setUser($user);
                // Logout remains possible when tenant membership or subscription has been removed.
                if($request->routeIs('inspectra.api.logout')){
                    $api->activate($token,[]);
                    return $this->checkedResponse($request,$next($request));
                }
                if($user->requiresTrialVerification()&&!$user->email_verified_at) ApiFailure::fail(403,'email_verification_required');
                if($tenant?->status!=='active'||$membership?->status!=='active'||$membership->id!==$token->membership_id||$membership->role!==$token->role||$membership->updated_at!==$token->membership_updated_at) ApiFailure::fail(403,'tenant_access_denied');
                if($request->route('tenant')!==null&&(string)$request->route('tenant')!==$token->tenant_id) ApiFailure::fail(404,'not_found');
                $context->activate($user,$token->tenant_id);
                $policy=app(SubscriptionPolicy::class)->forLockedQuota($token->tenant_id);
                if(!app(SubscriptionPolicy::class)->allows($policy,'api.external','read')) ApiFailure::fail(403,'api_access_denied');
                $api->activate($token,$policy);
                return $this->checkedResponse($request,$next($request));
            },3);
            $response->headers->set('Cache-Control','no-store, private');return $response;
        } catch(ApiTransactionRollback $rollback) {$rollback->response->headers->set('Cache-Control','no-store, private');return $rollback->response;}
        finally {$api->clear();$context->clear();$guard->forgetUser();Auth::shouldUse($previous);}
    }
    private function checkedResponse(Request $request,mixed $response): mixed
    {
        if($response->getStatusCode()>=400 && !($response->getStatusCode()===422 && $request->attributes->get('inspectra.api.denial_audited')===true)){
            throw new ApiTransactionRollback($response);
        }
        return $response;
    }
}
