<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\{InspectionReports,InspectionTableWriter,ReportSnapshot};
use App\Tenancy\TenantContext;
use Illuminate\Http\{Request,Response};

/** Private POST-only reports: fresh tenant and export authorization, no stored report or public URL. */
final class InspectionReportController
{
    public function __invoke(Request $request,string $tenant): Response {
        $ctx=app(TenantContext::class);$ctx->clear();
        try {
            $user=$request->user();abort_unless($user instanceof User,403);$ctx->activate($user,$tenant);
            $d=$request->validate(['mode'=>'required|in:unfit,annual','format'=>'required|in:print,xlsx,pdf',
                'category'=>'nullable|string|max:26','asset_code'=>'nullable|string|max:150','year'=>'required_if:mode,annual|nullable|integer|min:2000|max:2100']);
            $svc=app(InspectionReports::class);$format=$d['format'];$subject=$svc->identity($format);
            $document=app(ReportSnapshot::class)->capture(fn()=>$d['mode']==='unfit'?
                $svc->unfitDocument($d['category']??''):$svc->annualDocument($d['category']??'',trim($d['asset_code']??''),(int)$d['year']));
            abort_unless($subject===$svc->identity($format),403);
            $writer=app(InspectionTableWriter::class);$headers=['Cache-Control'=>'no-store, private','X-Content-Type-Options'=>'nosniff','Referrer-Policy'=>'no-referrer','X-Robots-Tag'=>'noindex, nofollow, noarchive'];
            if($format==='print'){
                $writer->validate($document);$nonce=base64_encode(random_bytes(18));
                $html=view('inspectra.inspection-report-print',['document'=>$document,'nonce'=>$nonce])->render();
                abort_unless($subject===$svc->identity($format),403);
                return response($html,200,$headers+['Content-Type'=>'text/html; charset=UTF-8',
                    'Content-Security-Policy'=>"default-src 'none'; style-src 'unsafe-inline'; script-src 'nonce-$nonce'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'"]);
            }
            $bytes=$writer->encode($document,$format);abort_unless($subject===$svc->identity($format),403);
            $mime=$format==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            return response($bytes,200,$headers+['Content-Type'=>$mime,'Content-Disposition'=>'attachment; filename="inspectra-'.$d['mode'].'.'.$format.'"']);
        } finally {$ctx->clear();}
    }
}
