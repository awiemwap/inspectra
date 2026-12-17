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

// Private inspection reports, separate from retired advanced analytics.
Route::post('/app/{tenant}/inspection-report', \App\Http\Controllers\InspectionReportController::class)
    ->middleware(['auth','throttle:10,1',\App\Http\Middleware\ResolveLocale::class])
    ->where('tenant','[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}')
    ->name('inspectra.inspection-reports.download');

Route::middleware(['guest', 'throttle:5,1', \App\Http\Middleware\ResolveLocale::class])->group(function () {
    Route::get('/register', [\App\Http\Controllers\TrialRegistrationController::class,'show'])->name('inspectra.trial.register');
    Route::post('/register', [\App\Http\Controllers\TrialRegistrationController::class,'store']);
    Route::get('/trial/notice', [\App\Http\Controllers\TrialRegistrationController::class,'notice'])->name('inspectra.trial.notice');
    Route::post('/trial/resend', [\App\Http\Controllers\TrialRegistrationController::class,'resend'])->name('inspectra.trial.resend');
});
Route::get('/trial/verify/{user}/{hash}', [\App\Http\Controllers\TrialRegistrationController::class,'verify'])->middleware(['signed','throttle:10,1'])->name('inspectra.trial.verify');

// Fragment is never transmitted in GET; only CSRF-protected POST carries the secret.
Route::middleware(['throttle:10,1', \App\Http\Middleware\ResolveLocale::class])->group(function () {
    Route::get('/member-invitations', [\App\Http\Controllers\MemberInvitationController::class,'show'])
        ->name('inspectra.invitation.show');
    Route::post('/member-invitations', [\App\Http\Controllers\MemberInvitationController::class,'accept'])
        ->name('inspectra.invitation.accept');
});

// Billing evidence is private, POST-only and independently authorized.
Route::middleware(['auth','throttle:10,1', \App\Http\Middleware\ResolveLocale::class])
    ->where(['tenant'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','invoice'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}'])
    ->group(function () {
        Route::post('/app/{tenant}/billing/{invoice}/submit',[\App\Http\Controllers\BillingController::class,'submit'])->name('inspectra.billing.submit');
        Route::post('/app/{tenant}/billing/{invoice}/cancel',[\App\Http\Controllers\BillingController::class,'cancel'])->name('inspectra.billing.cancel');
        Route::post('/app/{tenant}/billing/{invoice}/proof',[\App\Http\Controllers\BillingController::class,'proof'])->name('inspectra.billing.proof');
        Route::post('/admin/billing/{invoice}/proof',[\App\Http\Controllers\BillingController::class,'adminProof'])->name('inspectra.billing.admin-proof');
    });

// Public capability URL, strictly read-only: no user, tenant route binding or membership activation.
Route::get('/asset-qr/{identity}/{proof}', \App\Http\Controllers\PublicAssetQrController::class)
    ->where(['identity'=>\App\Services\AssetQrPayload::ID_PATTERN,'proof'=>'[a-f0-9]{64}'])
    ->middleware('throttle:60,1')->name('inspectra.asset-qr.public');
