<?php

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EncounterController;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PublicConfigController;
use App\Http\Controllers\Api\V1\PublicController;
use App\Http\Controllers\Api\V1\QueueController;
use App\Http\Controllers\Api\V1\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login');
    Route::get('/appointments/availability', [AppointmentController::class, 'availability'])->middleware(['feature:public_booking', 'throttle:60,1,appointments-availability']);
    Route::post('/appointments/public', [AppointmentController::class, 'store'])->middleware(['feature:public_booking', 'throttle:20,1,appointments-public']);
    Route::post('/public/booking/request-otp', [PublicController::class, 'requestBookingOtp'])->middleware(['feature:public_booking', 'throttle:5,1,booking-otp-request']);
    Route::post('/public/booking/verify-otp', [PublicController::class, 'verifyBookingOtp'])->middleware(['feature:public_booking', 'throttle:10,1,booking-otp-verify']);
    Route::get('/public/platform', PublicConfigController::class)->middleware('throttle:60,1,public-platform');
    Route::get('/queue/display', [QueueController::class, 'display'])->middleware(['feature:queue_display', 'throttle:60,1,queue-display']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::middleware('role:doctor,receptionist')->group(function () {
            Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
            Route::apiResource('patients', PatientController::class);
            Route::apiResource('appointments', AppointmentController::class)->except(['destroy']);
            Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'destroy']);
            Route::post('/appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn']);
            Route::get('/queue', [QueueController::class, 'index']);
            Route::post('/queue/check-in', [QueueController::class, 'store']);
            Route::post('/queue/call-next', [QueueController::class, 'callNext']);
            Route::post('/queue/{queue}/start', [QueueController::class, 'start']);
            Route::post('/queue/{queue}/complete', [QueueController::class, 'complete']);
            Route::post('/queue/{queue}/skip', [QueueController::class, 'skip']);
        });

        Route::middleware('role:doctor')->group(function () {
            Route::apiResource('encounters', EncounterController::class)->except(['destroy']);
            Route::get('/settings/schedules', [SettingsController::class, 'schedules']);
            Route::put('/settings/schedules', [SettingsController::class, 'upsertSchedule']);
            Route::get('/settings/closures', [SettingsController::class, 'closures']);
            Route::post('/settings/closures', [SettingsController::class, 'storeClosure']);
            Route::delete('/settings/closures/{closure}', [SettingsController::class, 'deleteClosure']);
            Route::get('/settings/audit-logs', [SettingsController::class, 'auditLogs']);
        });
    });
});
