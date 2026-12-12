<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/branding-assets/{tenant}/{kind}', \App\Http\Controllers\BrandingAssetController::class)->middleware('auth')->where(['tenant'=>'[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}','kind'=>'logo|favicon'])->name('inspectra.branding.asset');

Route::get('/branding-assets/{tenant}/{kind}', \App\Http\Controllers\BrandingAssetController::class)->middleware('auth')->where(['tenant'=>'[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}','kind'=>'logo|favicon'])->name('inspectra.branding.asset');
