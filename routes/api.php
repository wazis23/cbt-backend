<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\Student\ExamController;
use App\Http\Controllers\API\TokenController;
use App\Http\Controllers\API\Proctor\MonitoringController;
use App\Http\Controllers\API\Report\ResultController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AUTH (PUBLIC)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
    });

    /*
    |--------------------------------------------------------------------------
    | PROTECTED ROUTES
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | AUTH
        |--------------------------------------------------------------------------
        */
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
        });

        /*
        |--------------------------------------------------------------------------
        | RESULT (GURU & ADMIN)
        |--------------------------------------------------------------------------
        */
        Route::prefix('results')->group(function () {
            Route::get('/{examSessionId}', [ResultController::class, 'index']);
            Route::get('/{examSessionId}/export', [ResultController::class, 'export']);
        });

        /*
        |--------------------------------------------------------------------------
        | EXAM (SISWA)
        |--------------------------------------------------------------------------
        */
        Route::prefix('exam')->group(function () {

            Route::post('/start', [ExamController::class, 'start']);
            Route::post('/answer', [ExamController::class, 'saveAnswer']);
            Route::post('/submit', [ExamController::class, 'submit']);
            Route::post('/warning', [ExamController::class, 'checkWarning']);
            Route::get('/resume/{id}', [ExamController::class, 'resume']);

            // 🔥 ANTI CHEAT + TIMER
            Route::post('/heartbeat', [ExamController::class, 'heartbeat']);
            Route::post('/violation', [ExamController::class, 'violation']);
            Route::get('/timer/{attemptId}', [ExamController::class, 'timer']);
        });

        /*
        |--------------------------------------------------------------------------
        | TOKEN (SISWA)
        |--------------------------------------------------------------------------
        */
        Route::prefix('token')->group(function () {
            Route::post('/verify', [TokenController::class, 'verify']);
        });

        /*
        |--------------------------------------------------------------------------
        | ADMIN AREA (FULL CONTROL)
        |--------------------------------------------------------------------------
        */
        Route::middleware('role:admin')->prefix('admin')->group(function () {

            Route::get('/test', function () {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Admin access granted'
                ]);
            });

            // 🔥 MONITORING GLOBAL
            Route::prefix('monitor')->group(function () {
                Route::get('/all', [MonitoringController::class, 'all']);
                Route::get('/status', [MonitoringController::class, 'globalStatus']);
            });

            // 🔥 CONTROL SISWA
            Route::prefix('token')->group(function () {
                Route::post('/generate', [TokenController::class, 'generate']);
                Route::post('/reset-login', [TokenController::class, 'resetLogin']);
            });
        });

        /*
        |--------------------------------------------------------------------------
        | PROCTOR AREA
        |--------------------------------------------------------------------------
        */
        Route::middleware('proctor')->prefix('proctor')->group(function () {

            // 🔐 TOKEN
            Route::prefix('token')->group(function () {
                Route::post('/generate', [TokenController::class, 'generate']);
                Route::post('/reset-login', [TokenController::class, 'resetLogin']);
            });

            // 🔥 EXAM LIST
            Route::get('/exams', [MonitoringController::class, 'myExams']);

            // 🔥 MONITORING
            Route::prefix('monitor')->group(function () {
                Route::get('/{examSessionId}', [MonitoringController::class, 'participants']);
                Route::get('/detail/{attemptId}', [MonitoringController::class, 'detail']);
                Route::get('/status/{examSessionId}', [MonitoringController::class, 'status']);
                Route::post('/warning', [MonitoringController::class, 'sendWarning']);
            });
        });

    });

});