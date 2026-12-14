<?php
namespace App\Services\Field;
use App\Models\User;
use App\Services\Api\{ApiFailure,ApiTokens};
use App\Services\Notifications\ReminderInbox;
use App\Services\Saas\SubscriptionPolicy;
use Illuminate\Support\Facades\{Crypt,DB,Http};
use Illuminate\Support\Str;

/** FCM HTTP v1: generic reminder only; secrets never sent to app or logs. */
final class PushDelivery
{
    private ?string $accessToken=null;
    private int $accessUntil=0;
    private function enabled(): bool{return config('inspectra-field.push_enabled')===true;}
    public function register(object $t,string $registration): void {
        if(!$this->enabled())ApiFailure::fail(503,'push_disabled');
        $hash=hash('sha256',$registration);
        // An installation can target only one active session on this server.
        DB::table('mobile_push_devices')->where('registration_hash',$hash)->where('token_id','<>',$t->id)->delete();
        DB::table('mobile_push_devices')->updateOrInsert(['token_id'=>$t->id],['tenant_id'=>$t->tenant_id,
            'registration_hash'=>$hash,'registration_cipher'=>Crypt::encryptString($registration),'updated_at'=>ApiTokens::now()]);
    }
    private function project(): string {
        $project=config('inspectra-field.firebase_project');
        if(!is_string($project)||!preg_match('/\A[a-z][a-z0-9-]{4,62}\z/',$project))throw new \RuntimeException('Invalid Firebase configuration.');
        return $project;
    }
    public function diagnosis(bool $probe=false): string {
        if(!$this->enabled())return 'disabled';
        try{$project=$this->project();}catch(\Throwable){return 'invalid_project';}
        $path=config('inspectra-field.firebase_service_account');
        if(!is_string($path)||$path===''||!is_file($path)||!is_readable($path)||filesize($path)>65536)return 'credentials_unavailable';
        try{$json=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){return 'invalid_credentials_file';}
        if(($json['type']??null)!=='service_account'||($json['project_id']??null)!==$project||
            !filter_var($json['client_email']??null,FILTER_VALIDATE_EMAIL)||!is_string($json['private_key']??null))return 'invalid_credentials_file';
        try{if(!function_exists('openssl_pkey_get_private')||!@openssl_pkey_get_private($json['private_key']))return 'invalid_private_key';}catch(\Throwable){return 'invalid_private_key';}
        if($probe){try{$this->oauth();}catch(\Throwable){return 'oauth_failed';}}
        return $probe?'oauth_ok':'configured';
    }
    private function b64(string $s): string{return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
    private function oauth(): string {
        if($this->accessToken && $this->accessUntil>time()+60)return $this->accessToken;
        $path=config('inspectra-field.firebase_service_account');
        if(!is_string($path)||$path===''||!is_file($path)||filesize($path)>65536)throw new \RuntimeException('Firebase credentials unavailable.');
        $json=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
        if(($json['type']??null)!=='service_account'||($json['project_id']??null)!==$this->project()||!filter_var($json['client_email']??null,FILTER_VALIDATE_EMAIL)||!is_string($json['private_key']??null))
            throw new \RuntimeException('Invalid Firebase service account.');
        $now=time();
        $data=$this->b64(json_encode(['alg'=>'RS256','typ'=>'JWT'],JSON_THROW_ON_ERROR)).'.'.$this->b64(json_encode([
            'iss'=>$json['client_email'],'scope'=>'https://www.googleapis.com/auth/firebase.messaging','aud'=>'https://oauth2.googleapis.com/token',
            'iat'=>$now,'exp'=>$now+3600],JSON_THROW_ON_ERROR));
        if(!openssl_sign($data,$sig,$json['private_key'],OPENSSL_ALGO_SHA256))throw new \RuntimeException('Firebase signing failed.');
        $r=Http::asForm()->withOptions(['allow_redirects'=>false])->connectTimeout(5)->timeout(12)->post('https://oauth2.googleapis.com/token',[
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$data.'.'.$this->b64($sig)]);
        $access=$r->json('access_token');$expires=$r->json('expires_in');
        if(!$r->successful()||!is_string($access)||strlen($access)>8192||!is_numeric($expires))throw new \RuntimeException('Firebase OAuth failed.');
        $this->accessToken=$access;$this->accessUntil=$now+min(3600,(int)$expires);return $access;
    }
    /** Explicit action from the registered current session; no sensitive message or recipient selection. */
    public function testDevice(object $t): void {
        if($this->diagnosis()!=='configured')ApiFailure::fail(503,'push_backend_config');
        $device=DB::table('mobile_push_devices')->where('tenant_id',$t->tenant_id)->where('token_id',$t->id)->first();
        if(!$device)ApiFailure::fail(409,'push_not_registered');
        $key='inspectra:push-test:'.$t->tenant_id.':'.$t->user_id;
        if(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key,1))ApiFailure::fail(429,'rate_limited');
        \Illuminate\Support\Facades\RateLimiter::hit($key,60);
        try{
            $reg=Crypt::decryptString($device->registration_cipher);
            if(!hash_equals($device->registration_hash,hash('sha256',$reg)))throw new \RuntimeException('Invalid registration.');
            $response=Http::withToken($this->oauth())->withOptions(['allow_redirects'=>false])->connectTimeout(5)->timeout(12)
                ->post('https://fcm.googleapis.com/v1/projects/'.$this->project().'/messages:send',['message'=>[
                    'token'=>$reg,'notification'=>['title'=>'INSPECTRA','body'=>'Uji koneksi push / Push connectivity test'],
                    'android'=>['priority'=>'HIGH','ttl'=>'60s','notification'=>['tag'=>'inspectra_test']]
                ]]);
            if(!$response->successful()||!is_string($response->json('name')))ApiFailure::fail(503,'push_test_failed');
        }catch(ApiFailure $e){throw $e;}catch(\Throwable){ApiFailure::fail(503,'push_test_failed');}
    }
    public function enqueue(int $limit): int {
        if(!$this->enabled())return 0;
        $now=ApiTokens::now();$cut=now('UTC')->subDays(2)->format('Y-m-d H:i:s');
        $rows=DB::table('tenant_notifications as n')->join('mobile_api_tokens as t',fn($j)=>$j->on('t.tenant_id','=','n.tenant_id')->on('t.user_id','=','n.user_id'))
            ->join('mobile_push_devices as d',fn($j)=>$j->on('d.tenant_id','=','t.tenant_id')->on('d.token_id','=','t.id'))
            ->whereNull('t.revoked_at')->where('t.expires_at','>',$now)->whereNull('n.read_at')->where('n.created_at','>=',$cut)
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('mobile_push_deliveries as x')->whereColumn('x.notification_id','n.id')->whereColumn('x.token_id','t.id'))
            ->orderBy('n.created_at')->limit($limit)->get(['n.id as notification_id','t.id as token_id']);
        $count=0;
        foreach($rows as $r)$count+=DB::table('mobile_push_deliveries')->insertOrIgnore(['id'=>(string)Str::ulid(),'notification_id'=>$r->notification_id,
            'token_id'=>$r->token_id,'state'=>'pending','attempts'=>0,'next_at'=>$now,'created_at'=>$now]);
        return $count;
    }
    public function deliver(string $id): string {
        if(!$this->enabled())return 'skipped';
        $locator=DB::table('mobile_push_deliveries as x')->join('mobile_api_tokens as t','t.id','=','x.token_id')->where('x.id',$id)->first(['t.tenant_id','t.user_id']);
        if(!$locator)return 'skipped';
        return DB::transaction(function()use($id,$locator){
            // Match MobileBearer ordering. Do not retry the SQL transaction across an external send.
            $user=User::query()->whereKey($locator->user_id)->lockForUpdate()->first();
            $tenant=DB::table('tenants')->where('id',$locator->tenant_id)->lockForUpdate()->first();
            $m=DB::table('tenant_memberships')->where('tenant_id',$locator->tenant_id)->where('user_id',$locator->user_id)->lockForUpdate()->first();
            $query=DB::table('mobile_push_deliveries')->where('id',$id);
            $x=$query->lockForUpdate()->first();$now=ApiTokens::now();
            if(!$x||$x->state!=='pending'||$x->next_at>$now)return 'skipped';
            $token=DB::table('mobile_api_tokens')->where('id',$x->token_id)->where('tenant_id',$locator->tenant_id)->lockForUpdate()->first();
            $device=DB::table('mobile_push_devices')->where('token_id',$x->token_id)->where('tenant_id',$locator->tenant_id)->lockForUpdate()->first();
            $n=DB::table('tenant_notifications')->where('id',$x->notification_id)->where('tenant_id',$locator->tenant_id)->where('user_id',$locator->user_id)->lockForUpdate()->first();
            $p=app(SubscriptionPolicy::class)->forLockedQuota($locator->tenant_id);
            if(!$user||$tenant?->status!=='active'||$m?->status!=='active'||!$token||$token->revoked_at||$token->expires_at<=$now
                ||$token->membership_id!==$m->id||$token->role!==$m->role||$token->membership_updated_at!==$m->updated_at
                ||!hash_equals($token->credential_hash,ApiTokens::credential($user))||!$device||!$n||$n->read_at!==null
                ||$n->created_at<now('UTC')->subDays(2)->format('Y-m-d H:i:s')
                ||!app(SubscriptionPolicy::class)->allows($p,'api.external','read')||!app(ReminderInbox::class)->eligible($n,$p,$now,true)){
                $query->update(['state'=>'cancelled','next_at'=>null]);return 'cancelled';
            }
            $attempt=(int)$x->attempts+1;
            try{
                $reg=Crypt::decryptString($device->registration_cipher);
                if(!hash_equals($device->registration_hash,hash('sha256',$reg)))throw new \RuntimeException('Registration mismatch.');
                $r=Http::withToken($this->oauth())->withOptions(['allow_redirects'=>false])->connectTimeout(5)->timeout(12)
                    ->post('https://fcm.googleapis.com/v1/projects/'.$this->project().'/messages:send',['message'=>[
                        'token'=>$reg,'notification'=>['title'=>'INSPECTRA','body'=>'Ada pengingat baru. Buka aplikasi untuk melihat. / Open the app to check reminders.'],
                        'android'=>['priority'=>'NORMAL','ttl'=>'3600s','collapse_key'=>'inspectra_reminder','notification'=>['tag'=>'inspectra_reminder']]
                    ]]);
                $unregistered=false;foreach((array)$r->json('error.details') as $detail)if(($detail['errorCode']??null)==='UNREGISTERED')$unregistered=true;
                if($unregistered){DB::table('mobile_push_devices')->where('token_id',$x->token_id)->delete();$query->update(['state'=>'cancelled','attempts'=>$attempt,'next_at'=>null]);return 'cancelled';}
                if(!$r->successful()||!is_string($r->json('name')))throw new \RuntimeException('FCM delivery not confirmed.');
            }catch(\Throwable){
                $minutes=[1=>5,2=>15,3=>60][$attempt]??null;
                $query->update(['attempts'=>$attempt,'state'=>$minutes===null?'failed':'pending','next_at'=>$minutes===null?null:now('UTC')->addMinutes($minutes)->format('Y-m-d H:i:s')]);
                return $minutes===null?'failed':'retry';
            }
            $query->update(['state'=>'sent','attempts'=>$attempt,'next_at'=>null]);return 'sent';
        });
    }
}
