<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Saas\BillingService;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class BillingController
{
    private function tenant(Request $r,string $tenant,callable $action): mixed
    {
        $context=app(TenantContext::class);$context->clear();
        try {
            abort_unless($r->user() instanceof User,403);
            $context->activate($r->user(),$tenant);
            return $action(app(BillingService::class));
        } finally { $context->clear(); }
    }

    public function submit(Request $r,string $tenant,string $invoice): mixed
    {
        return $this->tenant($r,$tenant,function(BillingService $billing)use($r,$tenant,$invoice){
            try {
                $r->validate(['reference'=>'required|string|max:80','revision'=>'required|integer|min:0','proof'=>'nullable|file|max:2048']);
                $billing->submit($invoice,$r->input('reference'),$r->input('revision'),$r->file('proof'));
            } catch(ValidationException $e) {return redirect('/app/'.$tenant.'/billing')->withErrors($e->errors());}
            return redirect('/app/'.$tenant.'/billing');
        });
    }

    public function cancel(Request $r,string $tenant,string $invoice): mixed
    {
        return $this->tenant($r,$tenant,function(BillingService $billing)use($r,$tenant,$invoice){
            try {$billing->cancel($invoice,$r->input('revision'));}
            catch(ValidationException $e){return redirect('/app/'.$tenant.'/billing')->withErrors($e->errors());}
            return redirect('/app/'.$tenant.'/billing');
        });
    }

    public function proof(Request $r,string $tenant,string $invoice): mixed
    {
        return $this->tenant($r,$tenant,fn(BillingService $billing)=>$billing->download($invoice));
    }

    public function adminProof(string $invoice): mixed
    {
        return app(BillingService::class)->download($invoice,true);
    }
}
