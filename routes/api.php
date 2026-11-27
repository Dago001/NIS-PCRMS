<?php

use App\Http\Controllers\Api\V1\PassportApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['web', 'auth', 'account.active', 'mfa.verified', 'throttle:60,1'])
    ->group(function () {
        Route::get('/passports', [PassportApiController::class, 'index'])->name('api.v1.passports.index');
        Route::get('/qr/{token}', [PassportApiController::class, 'resolveQr'])->name('api.v1.qr.resolve');
        Route::get('/dashboard/summary', [PassportApiController::class, 'summary'])->name('api.v1.dashboard.summary');
    });
