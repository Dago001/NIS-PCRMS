<?php

use App\Http\Controllers\Api\V1\PassportApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['web', 'auth', 'account.active', 'password.fresh', 'mfa.verified', 'throttle:60,1'])
    ->group(function () {
        Route::get('/passports', [PassportApiController::class, 'index'])->middleware('permission:passports.view')->name('api.v1.passports.index');
        Route::get('/qr/{token}', [PassportApiController::class, 'resolveQr'])->middleware('permission:passports.view')->name('api.v1.qr.resolve');
        Route::get('/dashboard/summary', [PassportApiController::class, 'summary'])->middleware('permission:dashboard.view')->name('api.v1.dashboard.summary');
    });
