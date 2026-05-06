<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\Student\ExamController;
use App\Http\Controllers\API\TokenController;
use App\Http\Controllers\API\Proctor\MonitoringController;
use App\Http\Controllers\API\Report\ResultController;

// ADMIN
use App\Http\Controllers\API\Admin\UserController;
use App\Http\Controllers\API\Admin\CourseController;

// GURU
use App\Http\Controllers\API\ExamSessionController;
use App\Http\Controllers\API\Guru\QuestionController;
use App\Http\Controllers\API\Admin\QuestionBankController;
Route::prefix('v1')->group(function () {

    /*
    |=====================
    | AUTH
    |=====================
    */
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
    });

    /*
    |=====================
    | PROTECTED
    |=====================
    */
    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout']);

        /*
        |=====================
        | RESULT
        |=====================
        */
        Route::get('/results/{examSessionId}', [ResultController::class, 'index']);
        Route::get('/results/{examSessionId}/export', [ResultController::class, 'export']);

        /*
        |=====================
        | EXAM SISWA
        |=====================
        */
        Route::prefix('exam')->group(function () {

            /*
            |--------------------------------------------------------------------------
            | EXAM FLOW
            |--------------------------------------------------------------------------
            */

            // 🔥 START EXAM
            Route::post('/start', [ExamController::class, 'start']);

            // 🔥 CHECK RESUME
           Route::get('/resume/{attemptId}', [ExamController::class, 'resume']);

            // 🔥 RESUME WITH TOKEN
            Route::post('/resume-token', [ExamController::class, 'resumeWithToken']);

            /*
            |--------------------------------------------------------------------------
            | EXAM ACTION
            |--------------------------------------------------------------------------
            */

            // 🔥 SAVE ANSWER
            Route::post('/answer', [ExamController::class, 'saveAnswer']);

            // 🔥 SUBMIT
            Route::post('/submit', [ExamController::class, 'submit']);

            /*
            |--------------------------------------------------------------------------
            | REALTIME
            |--------------------------------------------------------------------------
            */

            // 🔥 TIMER
            Route::get('/timer/{attemptId}', [ExamController::class, 'timer']);

            // 🔥 HEARTBEAT
            Route::post('/heartbeat', [ExamController::class, 'heartbeat']);

            // 🔥 ANTI CHEAT
            Route::post('/violation', [ExamController::class, 'violation']);

            // 🔥 WARNING
            Route::post('/warning/check', [ExamController::class, 'checkWarning']);
        });

        /*
        |=====================
        | TOKEN
        |=====================
        */
        Route::post('/token/verify', [TokenController::class, 'verify']);

        /*
        |=====================
        | ADMIN
        |=====================
        */
        Route::middleware('role:admin')->prefix('admin')->group(function () {

            /*
            |--------------------------------------------------------------------------
            | USERS
            |--------------------------------------------------------------------------
            */

            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);

            /*
            |--------------------------------------------------------------------------
            | COURSES
            |--------------------------------------------------------------------------
            */

            // CRUD
            Route::get('/courses', [CourseController::class, 'index']);
            Route::post('/courses', [CourseController::class, 'store']);
            Route::get('/courses/{id}', [CourseController::class, 'show']);
            Route::put('/courses/{id}', [CourseController::class, 'update']);
            Route::delete('/courses/{id}', [CourseController::class, 'destroy']);

            // ACTION
            Route::post('/courses/{id}/toggle', [CourseController::class, 'toggle']);

            // DASHBOARD
            Route::get('/courses/{id}/dashboard', [CourseController::class, 'dashboard']);

            // USERS
            Route::get('/courses/{id}/users', [CourseController::class, 'users']);
            Route::post('/courses/{id}/assign', [CourseController::class, 'assignUser']);
            Route::post('/courses/{id}/remove', [CourseController::class, 'removeUser']);

            /*
            |--------------------------------------------------------------------------
            | EXAMS
            |--------------------------------------------------------------------------
            */

            // LIST EXAM
            Route::get(
                '/courses/{courseId}/exams',
                [ExamSessionController::class, 'index']
            );

            // CREATE EXAM
            Route::post(
                '/courses/{courseId}/exams',
                [ExamSessionController::class, 'store']
            );

            // DETAIL
            Route::get(
                '/exams/{id}',
                [ExamSessionController::class, 'show']
            );

            // UPDATE
            Route::put(
                '/exams/{id}',
                [ExamSessionController::class, 'update']
            );

            // DELETE
            Route::delete(
                '/exams/{id}',
                [ExamSessionController::class, 'destroy']
            );

            // RULE BUILDER
            Route::post(
                '/exams/{id}/rules',
                [ExamSessionController::class, 'saveRules']
            );

            /*
            |--------------------------------------------------------------------------
            | MONITORING
            |--------------------------------------------------------------------------
            */

            Route::get('/monitor/all', [MonitoringController::class, 'all']);

            Route::get(
                '/monitor/{examSessionId}',
                [MonitoringController::class, 'participants']
            );

            /*
            |--------------------------------------------------------------------------
            | TOKEN CONTROL
            |--------------------------------------------------------------------------
            */

            Route::post('/token/generate', [TokenController::class, 'generate']);

            Route::post('/token/reset-login', [TokenController::class, 'resetLogin']);

            /*
            |--------------------------------------------------------------------------
            | QUESTION BANK
            |--------------------------------------------------------------------------
            */

            // CATEGORY
            Route::get(
                '/courses/{id}/categories',
                [QuestionBankController::class, 'categories']
            );

            Route::post(
                '/courses/{id}/categories',
                [QuestionBankController::class, 'storeCategory']
            );

            // QUESTIONS
            Route::get('/questions', [QuestionBankController::class, 'index']);

            Route::post('/questions', [QuestionBankController::class, 'store']);

            Route::put('/questions/{id}', [QuestionBankController::class, 'update']);

            Route::delete('/questions/{id}', [QuestionBankController::class, 'destroy']);

            // IMPORT
            Route::post('/questions/import', [QuestionBankController::class, 'import']);

            Route::get('/questions/template', [QuestionBankController::class, 'template']);

            Route::post('/questions/preview', [QuestionBankController::class, 'preview']);

            /*
            |--------------------------------------------------------------------------
            | EVENTS
            |--------------------------------------------------------------------------
            */

            Route::get('/events', [MonitoringController::class, 'events']);
        });

        /*
        |=====================
        | GURU
        |=====================
        */
        Route::middleware('role:guru')->prefix('guru')->group(function () {

            /*
            |--------------------------------------------------------------------------
            | EXAMS
            |--------------------------------------------------------------------------
            */

            // LIST EXAM
            Route::get(
                '/courses/{courseId}/exams',
                [ExamSessionController::class, 'index']
            );

            // CREATE EXAM
            Route::post(
                '/courses/{courseId}/exams',
                [ExamSessionController::class, 'store']
            );

            // DETAIL
            Route::get(
                '/exams/{id}',
                [ExamSessionController::class, 'show']
            );

            // UPDATE
            Route::put(
                '/exams/{id}',
                [ExamSessionController::class, 'update']
            );

            // DELETE
            Route::delete(
                '/exams/{id}',
                [ExamSessionController::class, 'destroy']
            );

            // RULE BUILDER
            Route::post(
                '/exams/{id}/rules',
                [ExamSessionController::class, 'saveRules']
            );

            /*
            |--------------------------------------------------------------------------
            | QUESTION BANK
            |--------------------------------------------------------------------------
            */

            Route::get('/questions', [QuestionBankController::class, 'index']);

            Route::post('/questions', [QuestionBankController::class, 'store']);

            Route::put('/questions/{id}', [QuestionBankController::class, 'update']);

            Route::delete('/questions/{id}', [QuestionBankController::class, 'destroy']);
        });

        /*
        |=====================
        | PROKTOR
        |=====================
        */
        Route::middleware('proctor')->prefix('proctor')->group(function () {

            Route::post('/token/generate', [TokenController::class, 'generate']);
            Route::post('/token/reset-login', [TokenController::class, 'resetLogin']);

            Route::get('/exams', [MonitoringController::class, 'myExams']);

            Route::get('/monitor/{examSessionId}', [MonitoringController::class, 'participants']);
            Route::get('/monitor/detail/{attemptId}', [MonitoringController::class, 'detail']);
            Route::get('/monitor/status/{examSessionId}', [MonitoringController::class, 'status']);

            Route::post('/monitor/warning', [MonitoringController::class, 'sendWarning']);
        });

    });

});