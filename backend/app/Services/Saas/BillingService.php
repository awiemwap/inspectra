<?php

namespace App\Services\Saas;

use App\Models\User;
use App\Tenancy\{TenantContext,TenantPermissions};
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BillingService
{
    public const PROOF_MAX = 2097152;

    public function canAccess(): bool { return app(TenantPermissions::class)->roleAllows('subscription.manage'); }
    private function owner(): string
    {
        abort_unless($this->canAccess(),403);
        return app(TenantContext::class)->id();
    }
    private function admin(): int
    {
        abort_unless(PlanCatalog::authorized(),403);
        return (int) auth()->id();
    }
    private function lockedOwner(string $tenant): object
    {
        $t = DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
        $m = DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('user_id',auth()->id())->lockForUpdate()->first();
        abort_unless($t?->status === 'active' && $m?->status === 'active' && $m?->role === 'owner',403);
        $s = DB::table('tenant_subscriptions')->where('tenant_id',$tenant)->lockForUpdate()->first();
        abort_unless($s && app(SubscriptionPolicy::class)->forLockedQuota($tenant)['can_manage_billing'],403);
        return $s;
    }

    public static function validateQuote(object $invoice, array $version): void
    {
        $s = $version['settings'];
        if ((int)$invoice->plan_version_id !== $version['id'] || $invoice->plan_name !== $s['name']
            || $invoice->currency !== $s['currency'] || $invoice->billing_interval !== $s['billing_interval']
            || (int)$invoice->amount_minor !== $s['price_minor'] || $s['price_minor'] <= 0
            || !in_array($s['billing_interval'],['monthly','yearly'],true)) CommercialRules::reject('invoice');
    }

    public static function quoteFingerprint(object $i): string
    {
        return hash('sha256',json_encode([
            $i->id,$i->tenant_id,(int)$i->subscription_id,(int)$i->subscription_revision,
            (int)$i->plan_version_id,(int)$i->created_by,$i->request_key,$i->plan_name,
            $i->billing_interval,$i->currency,(int)$i->amount_minor,$i->payee_snapshot,$i->created_at,$i->expires_at,
        ],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    }

    public static function submissionFingerprint(object $s): string
    {
        return hash('sha256',json_encode([
            $s->invoice_id,$s->tenant_id,(int)$s->submitted_by,$s->claimed_reference,
            $s->proof_mime,$s->proof_size===null?null:(int)$s->proof_size,$s->proof_sha256,$s->created_at,
        ],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    }

    private function enabled(): string
    {
        if (config('inspectra-billing.enabled') !== true) CommercialRules::reject('billing','inspectra-ui.billing_disabled');
        return app(SaasRegistry::class)->text(config('inspectra-billing.payee'),1000,'payee');
    }

    private function eligible(array $sub, array $v): bool
    {
        $s=$v['settings'];
        if ($s['currency'] !== config('inspectra-billing.currency') || $s['price_minor'] <= 0 || !in_array($s['billing_interval'],['monthly','yearly'],true)) return false;
        $renew=$sub['base_state']==='active' && CommercialRules::now() < $sub['ends_at'];
        if ($renew) return $sub['plan_version_id']===$v['id'];
        return !DB::table('subscription_plan_versions')->where('plan_id',$v['plan_id'])->where('status','published')->where('version_number','>',$v['version_number'])->exists();
    }

    private function invoice(string $tenant,string $id,bool $lock=false): object
    {
        $q=DB::table('billing_invoices')->where('tenant_id',$tenant)->where('id',$id);
        $row=($lock?$q->lockForUpdate():$q)->first();
        abort_unless($row,404);
        return $row;
    }
    private function event(object $i,string $action,?string $from,string $to,int $revision,int $actor,string $reason,string $now): void
    {
        DB::table('billing_invoice_events')->insert(['invoice_id'=>$i->id,'tenant_id'=>$i->tenant_id,'action'=>$action,'from_state'=>$from,'to_state'=>$to,'revision'=>$revision,'actor_id'=>$actor,'reason'=>$reason,'created_at'=>$now]);
    }
    private function change(object $i,string $to,string $action,int $actor,string $reason,string $now): void
    {
        if (DB::table('billing_invoices')->where('id',$i->id)->where('tenant_id',$i->tenant_id)->where('revision',$i->revision)
            ->update(['status'=>$to,'revision'=>(int)$i->revision+1,'updated_at'=>$now])!==1) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
        $this->event($i,$action,$i->status,$to,(int)$i->revision+1,$actor,$reason,$now);
    }

    public function listing(int $page=1): array
    {
        $tenant=$this->owner();
        $policy=app(SubscriptionPolicy::class)->forCurrentTenant();
        $sub=DB::table('tenant_subscriptions')->where('tenant_id',$tenant)->first();
        $plans=[];
        if ($sub && $policy['can_manage_billing'] && config('inspectra-billing.enabled')===true) {
            $before=CommercialRules::subscriptionSnapshot($sub);
            $rows=DB::table('subscription_plan_versions')->where('status','published')
                ->where(fn($q)=>$q->where('id',$before['plan_version_id'])->orWhereNotExists(function($q){
                    $q->selectRaw('1')->from('subscription_plan_versions as newer')->whereColumn('newer.plan_id','subscription_plan_versions.plan_id')->where('newer.status','published')->whereColumn('newer.version_number','>','subscription_plan_versions.version_number');
                }))->orderBy('id')->limit(201)->get();
            foreach($rows as $r) {
                $v=app(PlanCatalog::class)->snapshot($r);
                if($this->eligible($before,$v)) $plans[]=$v;
            }
        }
        $invoices=DB::table('billing_invoices as i')->leftJoin('billing_submissions as s','s.invoice_id','=','i.id')
            ->where('i.tenant_id',$tenant)->select('i.*','s.proof_mime','s.claimed_reference')->orderByDesc('i.id')->offset((max(1,min(10000,$page))-1)*25)->limit(26)->get();
        $rejections=DB::table('billing_invoice_events')->where('tenant_id',$tenant)->whereIn('invoice_id',$invoices->pluck('id'))->where('action','reject')->pluck('reason','invoice_id');
        return ['tenant'=>$tenant,'plans'=>$plans,'invoices'=>$invoices->take(25),'more'=>$invoices->count()>25,'rejections'=>$rejections,'sub'=>$sub,'enabled'=>config('inspectra-billing.enabled')===true,'eligible'=>$policy['can_manage_billing']];
    }

    public function create(mixed $versionId,mixed $expectedRevision,string $requestKey,bool $confirmed): string
    {
        $tenant=$this->owner();
        $id=CommercialRules::number($versionId,SaasRegistry::MAX_LIMIT,'versionId');
        $rev=CommercialRules::number($expectedRevision,4294967295,'revision');
        if (!$confirmed || !preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/i',$requestKey)) CommercialRules::reject('invoice');
        return DB::transaction(function() use($tenant,$id,$rev,$requestKey){
            $row=$this->lockedOwner($tenant);
            $existing=DB::table('billing_invoices')->where('tenant_id',$tenant)->where('request_key',$requestKey)->lockForUpdate()->first();
            if($existing) {
                if((int)$existing->plan_version_id!==$id || (int)$existing->subscription_revision!==$rev) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
                return $existing->id;
            }
            $payee=$this->enabled();
            $before=CommercialRules::subscriptionSnapshot($row);
            if($before['revision']!==$rev) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
            if(DB::table('billing_invoices')->where('tenant_id',$tenant)->whereIn('status',['pending','review'])->lockForUpdate()->first()) CommercialRules::reject('invoice','inspectra-ui.billing_open');
            $now=CommercialRules::now();
            if(DB::table('billing_invoices')->where('tenant_id',$tenant)->where('created_at','>=',CarbonImmutable::parse($now,'UTC')->subDay()->format(CommercialRules::FORMAT))->count()>=10) CommercialRules::reject('invoice','inspectra-ui.billing_limit');
            $v=app(SubscriptionPolicy::class)->version($id,true);
            if(!$this->eligible($before,$v)) CommercialRules::reject('invoice','inspectra-ui.billing_cycle_change');
            BillingTerms::period($before,$v,$now);
            $s=$v['settings'];
            $data=['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'subscription_id'=>$before['id'],'subscription_revision'=>$rev,'created_by'=>auth()->id(),
                'request_key'=>$requestKey,'plan_version_id'=>$id,'plan_name'=>$s['name'],'currency'=>$s['currency'],'billing_interval'=>$s['billing_interval'],'amount_minor'=>$s['price_minor'],
                'payee_snapshot'=>$payee,'status'=>'pending','revision'=>0,'created_at'=>$now,'updated_at'=>$now,
                'expires_at'=>CarbonImmutable::parse($now,'UTC')->addDays(7)->format(CommercialRules::FORMAT)];
            DB::table('billing_invoices')->insert($data);
            $this->event((object)$data,'create',null,'pending',0,(int)auth()->id(),'Quote SHA256 '.self::quoteFingerprint((object)$data),$now);
            return $data['id'];
        },3);
    }

    private function proof(?UploadedFile $file): array
    {
        $empty=['proof_mime'=>null,'proof_size'=>null,'proof_sha256'=>null,'proof_payload'=>null];
        if(!$file) return $empty;
        if(!$file->isValid() || $file->getSize()<1 || $file->getSize()>self::PROOF_MAX) CommercialRules::reject('proof','inspectra-ui.billing_proof_invalid');
        $bytes=file_get_contents($file->getRealPath(),false,null,0,self::PROOF_MAX+1);
        if(!is_string($bytes)||strlen($bytes)>self::PROOF_MAX) CommercialRules::reject('proof','inspectra-ui.billing_proof_invalid');
        $image=@getimagesizefromstring($bytes);
        if(!$image || !in_array($image['mime'],['image/png','image/jpeg'],true) || $image[0]<1 || $image[1]<1 || $image[0]>5000 || $image[1]>5000) CommercialRules::reject('proof','inspectra-ui.billing_proof_invalid');
        return ['proof_mime'=>$image['mime'],'proof_size'=>strlen($bytes),'proof_sha256'=>hash('sha256',$bytes),'proof_payload'=>base64_encode($bytes)];
    }

    public function submit(string $id,mixed $reference,mixed $revision,?UploadedFile $file=null): void
    {
        $tenant=$this->owner(); $ref=BillingTerms::reference($reference);
        $rev=CommercialRules::number($revision,4294967295,'revision'); $proof=$this->proof($file);
        DB::transaction(function()use($tenant,$id,$ref,$rev,$proof){
            $sub=$this->lockedOwner($tenant); $i=$this->invoice($tenant,$id,true); $now=CommercialRules::now();
            $origin=DB::table('billing_invoice_events')->where('invoice_id',$id)->where('tenant_id',$tenant)->where('revision',0)->first();
            if(!$origin || $origin->reason!=='Quote SHA256 '.self::quoteFingerprint($i)) CommercialRules::reject('invoice');
            if($i->status!=='pending' || (int)$i->revision!==$rev || $i->expires_at <= $now || (int)$sub->revision!==(int)$i->subscription_revision) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
            $submission=['invoice_id'=>$id,'tenant_id'=>$tenant,'submitted_by'=>auth()->id(),'claimed_reference'=>$ref,'created_at'=>$now]+$proof;
            DB::table('billing_submissions')->insert($submission);
            $this->change($i,'review','submit',(int)auth()->id(),'Submission SHA256 '.self::submissionFingerprint((object)$submission),$now);
        },3);
    }

    public function cancel(string $id,mixed $revision): void
    {
        $tenant=$this->owner();$rev=CommercialRules::number($revision,4294967295,'revision');
        DB::transaction(function()use($tenant,$id,$rev){
            $this->lockedOwner($tenant); $i=$this->invoice($tenant,$id,true);
            if($i->status!=='pending'||(int)$i->revision!==$rev) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
            $this->change($i,'cancelled','cancel',(int)auth()->id(),'Owner cancelled',CommercialRules::now());
        },3);
    }

    public function adminListing(int $page=1): array
    {
        $this->admin();
        $rows=DB::table('billing_invoices as i')->leftJoin('billing_submissions as s','s.invoice_id','=','i.id')->leftJoin('billing_verified_payments as p','p.invoice_id','=','i.id')->join('tenants as t','t.id','=','i.tenant_id')
            ->select('i.*','s.proof_mime','s.claimed_reference','p.bank_reference','p.verified_at','p.applied_revision','t.name as tenant_name')
            ->orderByRaw("CASE WHEN i.status = 'review' THEN 0 ELSE 1 END")->orderByDesc('i.id')->offset((max(1,min(10000,$page))-1)*25)->limit(26)->get();
        return ['invoices'=>$rows->take(25),'more'=>$rows->count()>25];
    }

    private function review(string $id,callable $callback): mixed
    {
        $actor=$this->admin();
        return DB::transaction(function()use($id,$actor,$callback){
            abort_unless(User::query()->whereKey($actor)->lockForUpdate()->first()?->is_super_admin===true,403);
            // Read invoice locator before locking, then re-read under tenant and subscription locks.
            $tenant=DB::table('billing_invoices')->where('id',$id)->value('tenant_id');
            abort_unless($tenant,404);
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            DB::table('tenant_subscriptions')->where('tenant_id',$tenant)->lockForUpdate()->first();
            $i=$this->invoice($tenant,$id,true);
            return $callback($i,$actor);
        },3);
    }

    public function approve(string $id,mixed $revision,mixed $amount,mixed $currency,mixed $reference,bool $verified,mixed $reason): void
    {
        $rev=CommercialRules::number($revision,4294967295,'revision');$amount=CommercialRules::number($amount,SaasRegistry::MAX_PRICE);
        $ref=BillingTerms::reference($reference);$reason=app(SaasRegistry::class)->reason($reason);
        if(!$verified) CommercialRules::reject('verified');
        try {
            $this->review($id,function($i,$actor)use($rev,$amount,$currency,$ref,$reason){
                if($i->status==='paid') {
                    $p=DB::table('billing_verified_payments')->where('invoice_id',$i->id)->first();
                    if($p && $p->bank_reference===$ref && (int)$p->amount_minor===$amount && $p->currency===$currency && $p->applied_revision!==null) return;
                }
                if($i->status!=='review'||(int)$i->revision!==$rev || (int)$i->amount_minor!==$amount || $i->currency!==$currency) CommercialRules::reject('invoice','inspectra-ui.billing_mismatch');
                $s=DB::table('billing_submissions')->where('tenant_id',$i->tenant_id)->where('invoice_id',$i->id)->lockForUpdate()->first();
                if(!$s || $s->claimed_reference!==$ref || $s->created_at >= $i->expires_at || (int)$s->submitted_by===$actor || (int)$i->created_by===$actor) CommercialRules::reject('invoice','inspectra-ui.billing_mismatch');
                $create=DB::table('billing_invoice_events')->where('invoice_id',$i->id)->where('tenant_id',$i->tenant_id)->where('revision',0)->first();
                $submit=DB::table('billing_invoice_events')->where('invoice_id',$i->id)->where('tenant_id',$i->tenant_id)->where('revision',1)->first();
                if(!$create || !$submit || $create->action!=='create' || $submit->action!=='submit'
                    || $create->reason!=='Quote SHA256 '.self::quoteFingerprint($i)
                    || $submit->reason!=='Submission SHA256 '.self::submissionFingerprint($s)) CommercialRules::reject('invoice');
                self::proofBytes($s);
                $now=CommercialRules::now();
                DB::table('billing_verified_payments')->insert(['invoice_id'=>$i->id,'tenant_id'=>$i->tenant_id,'verified_by'=>$actor,'bank_reference'=>$ref,'reference_key'=>hash('sha256',$ref),'amount_minor'=>$amount,'currency'=>$currency,'verified_at'=>$now]);
                app(TenantSubscriptionCatalog::class)->applyVerifiedPayment($i->tenant_id,$i->id);
                $this->change($i,'paid','approve',$actor,$reason,$now);
            });
        } catch(UniqueConstraintViolationException $e) { CommercialRules::reject('reference','inspectra-ui.billing_duplicate'); }
    }

    public function reject(string $id,mixed $revision,mixed $reason): void
    {
        $rev=CommercialRules::number($revision,4294967295,'revision');$reason=app(SaasRegistry::class)->reason($reason);
        $this->review($id,function($i,$actor)use($rev,$reason){
            if($i->status!=='review'||(int)$i->revision!==$rev) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
            $this->change($i,'rejected','reject',$actor,$reason,CommercialRules::now());
        });
    }

    public static function proofBytes(object $s): ?string
    {
        if($s->proof_payload===null) {
            if($s->proof_mime!==null||$s->proof_size!==null||$s->proof_sha256!==null) CommercialRules::reject('proof');
            return null;
        }
        if(strlen($s->proof_payload)>ceil(self::PROOF_MAX/3)*4) CommercialRules::reject('proof');
        $bytes=base64_decode($s->proof_payload,true);
        if(!is_string($bytes)||strlen($bytes)!==(int)$s->proof_size||strlen($bytes)>self::PROOF_MAX||!hash_equals((string)$s->proof_sha256,hash('sha256',$bytes))) CommercialRules::reject('proof');
        $image=@getimagesizefromstring($bytes);
        if(!$image||!in_array($image['mime'],['image/jpeg','image/png'],true)||$image['mime']!==$s->proof_mime||$image[0]>5000||$image[1]>5000) CommercialRules::reject('proof');
        return $bytes;
    }
    public function download(string $id,bool $admin=false): \Illuminate\Http\Response
    {
        $q=DB::table('billing_submissions')->where('invoice_id',$id);
        if($admin) $this->admin(); else $q->where('tenant_id',$this->owner());
        $s=$q->first();abort_unless($s,404);
        $bytes=self::proofBytes($s);abort_unless($bytes!==null,404);
        return response($bytes,200,['Content-Type'=>'application/octet-stream','Content-Disposition'=>'attachment; filename="payment-proof.'.($s->proof_mime==='image/png'?'png':'jpg').'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
