<?php

use App\Http\Controllers\Api\ApiGisController;
use App\Http\Controllers\Api\ApiNotificationController;
use App\Http\Controllers\Api\ApiRtlhController;
use App\Http\Controllers\Notifications\FcmTokenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/fcm/token', [FcmTokenController::class, 'store'])->name('api.fcm.token.store');
    Route::delete('/fcm/token', [FcmTokenController::class, 'destroy'])->name('api.fcm.token.destroy');
});

Route::middleware(['bakawan.api:gis:read', 'throttle:api'])->group(function () {
    Route::get('geojson/rtlh', [ApiGisController::class, 'rtlh'])->name('api.gis.rtlh');
    Route::get('geojson/penerima-bantuan', [ApiGisController::class, 'penerimaBantuan'])
        ->name('api.gis.penerima-bantuan');
    Route::get('rtlhRealisasi', [ApiGisController::class, 'rtlhRealisasi'])->name('api.gis.rtlh-realisasi');
});

Route::middleware(['bakawan.api:rtlh:read', 'throttle:api'])->group(function () {
    Route::get('rtlh/status-summary', [ApiRtlhController::class, 'statusSummary'])
        ->name('api.rtlh.status-summary');
    Route::get('rtlh/list', [ApiRtlhController::class, 'list'])->name('api.rtlh.list');
    Route::get('rtlh/realisasi', [ApiRtlhController::class, 'realisasi'])->name('api.rtlh.realisasi');
    Route::get('recent-activity', ApiNotificationController::class)->name('api.recent-activity');
});
