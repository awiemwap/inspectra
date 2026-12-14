<?php

namespace App\Console\Commands;

use App\Services\Saas\{BillingService,BillingTerms,CommercialRules,SubscriptionPolicy};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema};
use Carbon\CarbonImmutable;

/** Read-only operational integrity audit; pause commercial writes while running. */
final class AuditBilling extends Command
{
    protected $signature='inspectra:audit-billing';
    protected $description='Audit invoices, payment evidence and exactly-once subscription transitions';

    public function handle(): int
    {
        foreach(['billing_invoices','billing_submissions','billing_verified_payments','billing_invoice_events'] as $table) {
            if(!Schema::hasTable($table)) {$this->error('Missing billing schema.');return self::FAILURE;}
        }
        $errors=0;$total=0;
        foreach(['billing_submissions','billing_verified_payments','billing_invoice_events'] as $table) {
            $errors+=DB::table($table.' as c')->leftJoin('billing_invoices as i',fn($j)=>$j->on('c.invoice_id','=','i.id')->on('c.tenant_id','=','i.tenant_id'))->whereNull('i.id')->count();
        }
        $errors+=DB::table('billing_invoices as i')->leftJoin('tenant_subscriptions as s',fn($j)=>$j->on('i.subscription_id','=','s.id')->on('i.tenant_id','=','s.tenant_id'))->whereNull('s.id')->count();
        $errors+=DB::table('billing_invoices')->select('tenant_id')->whereIn('status',['pending','review'])->groupBy('tenant_id')->havingRaw('COUNT(*) > 1')->get()->count();
        foreach(DB::table('billing_invoices')->orderBy('id')->lazyById(100) as $i) {
            $total++;
            try { if(!$this->valid($i)) $errors++; } catch(\Throwable $e) {$errors++;}
        }
        $paid=DB::table('billing_invoices')->where('status','paid')->count();
        $review=DB::table('billing_invoices')->where('status','review')->count();
        $expired=DB::table('billing_invoices')->where('status','pending')->where('expires_at','<=',CommercialRules::now())->count();
        $this->line("Invoices: $total; Paid: $paid; Under review: $review; Expired pending: $expired; Errors: $errors");
        return $errors===0?self::SUCCESS:self::FAILURE;
    }

    private function valid(object $i): bool
    {
        $v=app(SubscriptionPolicy::class)->version((int)$i->plan_version_id);
        BillingService::validateQuote($i,$v);
        if(trim($i->payee_snapshot)===''||mb_strlen($i->payee_snapshot)>1000||!preg_match('/\A[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}\z/',$i->request_key))return false;
        $created=CommercialRules::date($i->created_at);
        if(CarbonImmutable::parse($created,'UTC')->addDays(7)->format(CommercialRules::FORMAT)!==$i->expires_at)return false;
        $s=DB::table('billing_submissions')->where('invoice_id',$i->id)->first();
        $p=DB::table('billing_verified_payments')->where('invoice_id',$i->id)->first();
        $events=DB::table('billing_invoice_events')->where('invoice_id',$i->id)->orderBy('revision')->limit(4)->get();
        $chain=match($i->status){
            'pending'=>['create'],'cancelled'=>['create','cancel'],'review'=>['create','submit'],
            'paid'=>['create','submit','approve'],'rejected'=>['create','submit','reject'],default=>[],
        };
        if(!$chain||count($chain)!==$events->count()||(int)$i->revision!==count($chain)-1)return false;
        $state=null;$at=$created;
        foreach($events as $rev=>$e){
            $next=match($e->action){'create'=>'pending','cancel'=>'cancelled','submit'=>'review','approve'=>'paid','reject'=>'rejected',default=>null};
            if($e->action!==$chain[$rev]||$e->tenant_id!==$i->tenant_id||(int)$e->revision!==$rev||$e->from_state!==$state||$e->to_state!==$next
                ||CommercialRules::date($e->created_at)<$at||trim($e->reason)===''||!DB::table('users')->where('id',$e->actor_id)->exists())return false;
            if($rev===0 && ($e->created_at!==$created||(int)$e->actor_id!==(int)$i->created_by||$e->reason!=='Quote SHA256 '.BillingService::quoteFingerprint($i)))return false;
            if($e->action==='submit' && (!$s||$s->created_at!==$e->created_at||(int)$s->submitted_by!==(int)$e->actor_id||$e->reason!=='Submission SHA256 '.BillingService::submissionFingerprint($s)))return false;
            $state=$next;$at=$e->created_at;
        }
        if($state!==$i->status||$i->updated_at!==$at)return false;
        if(in_array($i->status,['review','paid','rejected'],true)!==($s!==null)||($i->status==='paid')!==($p!==null))return false;
        if($s) {
            if($s->tenant_id!==$i->tenant_id||BillingTerms::reference($s->claimed_reference)!==$s->claimed_reference||$s->created_at>=$i->expires_at)return false;
            BillingService::proofBytes($s);
        }
        if($p){
            $last=$events->last();
            if($p->tenant_id!==$i->tenant_id||$p->bank_reference!==$s->claimed_reference||!hash_equals($p->reference_key,hash('sha256',$p->bank_reference))
                ||$p->currency!==$i->currency||(int)$p->amount_minor!==(int)$i->amount_minor||(int)$p->verified_by===(int)$s->submitted_by||(int)$p->verified_by===(int)$i->created_by
                ||$p->verified_at!==$last->created_at||(int)$p->verified_by!==(int)$last->actor_id||(int)$p->applied_revision!==(int)$i->subscription_revision+1)return false;
            $transition=DB::table('tenant_subscription_events')->where('tenant_id',$i->tenant_id)->where('subscription_id',$i->subscription_id)
                ->where('revision',$p->applied_revision)->where('action','paid_activation')->where('reason','Paid invoice '.$i->id)->first();
            if(!$transition||$transition->created_at!==$p->verified_at||(int)$transition->actor_id!==(int)$p->verified_by)return false;
            $before=CommercialRules::subscriptionSnapshot((object)json_decode($transition->before_snapshot,true,32,JSON_THROW_ON_ERROR));
            $after=CommercialRules::subscriptionSnapshot((object)json_decode($transition->after_snapshot,true,32,JSON_THROW_ON_ERROR));
            if(BillingTerms::period($before,$v,$p->verified_at)!==$after)return false;
        }
        return true;
    }
}
