<?php

namespace App\Http\Controllers;

use App\Services\PublicAssetQr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PublicAssetQrController
{
    public function __invoke(Request $request, string $identity, string $proof, PublicAssetQr $service): Response
    {
        $previous = app()->getLocale();
        $locale = $request->query('lang','id');
        if (!is_string($locale) || !in_array($locale,['id','en'],true)) $locale='id';
        app()->setLocale($locale);
        try {
            $input=$request->query('page',1);
            $page=is_scalar($input)?filter_var($input,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>PublicAssetQr::MAX_PAGE]]):false;
            $asset = $service->lookup($identity,$proof,$page===false?1:$page);
            return response()->view('inspectra.public-asset-qr', ['asset'=>$asset], $asset === null ? 404 : 200, [
                'Cache-Control'=>'private, no-store, max-age=0',
                'X-Robots-Tag'=>'noindex, nofollow, noarchive',
                'Referrer-Policy'=>'no-referrer',
                'X-Content-Type-Options'=>'nosniff',
                'Content-Security-Policy'=>"default-src 'none'; style-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
            ]);
        } finally {
            app()->setLocale($previous);
        }
    }
}
