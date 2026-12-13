<?php

use Illuminate\Support\Facades\Route;
Route::get('/', function () {
    return view('welcome');
});
Route::get('/branding-assets/{tenant}/{kind}', \App\Http\Controllers\BrandingAssetController::class)->middleware('auth')->where(['tenant'=>'[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}','kind'=>'logo|favicon'])->name('inspectra.branding.asset');

// Private aggregate report delivery. The controller validates route tenant,
// current actor, short-lived applied-filter token and format on every POST.
Route::post('/app/{tenant}/report-download', \App\Http\Controllers\ReportDownloadController::class)
    ->middleware(['auth', 'throttle:10,1', \App\Http\Middleware\ResolveLocale::class])
    ->where('tenant', '[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}')
    ->name('inspectra.reports.download');
