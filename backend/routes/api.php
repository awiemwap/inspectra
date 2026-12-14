<?php

use App\Http\Controllers\Api\{AuthController,InspectionController,FieldController,OfflineController};
use App\Http\Middleware\MobileBearer;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('inspectra.api.')->group(function(){
    Route::post('/auth/login',[AuthController::class,'login'])->middleware('throttle:10,1')->name('login');
    Route::middleware(['throttle:180,1',MobileBearer::class])->group(function(){
        Route::get('/me',[AuthController::class,'me'])->name('me');
        Route::get('/tenants',[AuthController::class,'tenants'])->name('tenants');
        Route::get('/auth/devices',[AuthController::class,'devices'])->name('devices');
        Route::delete('/auth/devices/{device}',[AuthController::class,'revoke'])->where('device','[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}')->name('revoke');
        Route::post('/auth/logout',[AuthController::class,'logout'])->name('logout');
        Route::post('/auth/logout-all',[AuthController::class,'logoutAll'])->name('logout-all');
        Route::prefix('tenants/{tenant}')->where(['tenant'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','asset'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','task'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','execution'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','question'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','finding'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}','order'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}'])->group(function(){
            Route::post('/field/offline',[OfflineController::class,'prepare'])->name('field.offline.prepare');
            Route::prefix('/field/offline/{permit}')->where(['permit'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}'])->group(function(){
                Route::post('/sync',[OfflineController::class,'sync'])->name('field.offline.sync');
                Route::get('/',[OfflineController::class,'status'])->name('field.offline.status');
                Route::delete('/',[OfflineController::class,'cancel'])->name('field.offline.cancel');
            });
            Route::get('/field/settings',[FieldController::class,'settings'])->name('field.settings');
            Route::get('/field/inbox',[FieldController::class,'inbox'])->name('field.inbox');
            Route::put('/field/push',[FieldController::class,'registerPush'])->name('field.push');
            Route::post('/field/push/test',[FieldController::class,'testPush'])->name('field.push.test');
            Route::delete('/field/push',[FieldController::class,'unregisterPush'])->name('field.push.remove');
            Route::get('/field/patrols',[FieldController::class,'patrols'])->name('field.patrols');
            Route::post('/field/patrols',[FieldController::class,'start'])->name('field.patrol.start');
            Route::prefix('/field/patrols/{patrol}')->where(['patrol'=>'[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}'])->group(function(){
                Route::post('/challenge',[FieldController::class,'challenge'])->name('field.patrol.challenge');
                Route::post('/check',[FieldController::class,'check'])->name('field.patrol.check');
                Route::post('/finish',[FieldController::class,'finish'])->name('field.patrol.finish');
                Route::post('/cancel',[FieldController::class,'cancel'])->name('field.patrol.cancel');
            });
            Route::get('/asset-types',[InspectionController::class,'assetTypes'])->name('asset-types');
            Route::get('/assets',[InspectionController::class,'assets'])->name('assets');
            Route::get('/assets/{asset}',[InspectionController::class,'asset'])->name('asset');
            Route::get('/assets/{asset}/inspection-profile',[InspectionController::class,'assetProfile'])->name('asset.profile');
            Route::post('/qr/resolve',[InspectionController::class,'resolveQr'])->name('qr');
            Route::get('/tasks',[InspectionController::class,'tasks'])->name('tasks');
            Route::get('/tasks/{task}',[InspectionController::class,'showTask'])->name('task');
            Route::post('/tasks/{task}/start',[InspectionController::class,'start'])->name('start');
            Route::get('/executions/{execution}',[InspectionController::class,'showExecution'])->name('execution');
            Route::put('/executions/{execution}/draft',[InspectionController::class,'draft'])->name('draft');
            Route::put('/executions/{execution}/evidence/{question}',[InspectionController::class,'evidence'])->name('evidence');
            Route::get('/findings',[InspectionController::class,'findings'])->name('findings');
            Route::get('/findings/{finding}',[InspectionController::class,'finding'])->name('finding');
            Route::get('/work-orders',[InspectionController::class,'workOrders'])->name('work-orders');
            Route::get('/work-orders/{order}',[InspectionController::class,'workOrder'])->name('work-order');
            Route::post('/executions/{execution}/submit',[InspectionController::class,'submit'])->name('submit');
        });
    });
});
