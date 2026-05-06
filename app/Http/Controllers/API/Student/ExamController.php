<?php

namespace App\Http\Controllers\API\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\ExamService;
use App\Services\TokenService;

use App\Models\ExamAttempt;

class ExamController extends Controller
{
    protected $examService;
    protected $tokenService;

    public function __construct(
        ExamService $examService,
        TokenService $tokenService
    ) {
        $this->examService = $examService;
        $this->tokenService = $tokenService;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER
    |--------------------------------------------------------------------------
    */

    private function getAttempt($attemptId)
    {
        return ExamAttempt::with([
            'examSession:id,duration,show_score'
        ])
        ->where('id', $attemptId)
        ->where('student_id', auth()->id())
        ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | DEVICE ID
    |--------------------------------------------------------------------------
    */

    private function getDeviceId(Request $request)
    {
        return sha1(
            $request->ip() .
            $request->userAgent()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | START EXAM
    |--------------------------------------------------------------------------
    */

    public function start(Request $request)
    {
        $request->validate([
            'exam_session_id' => 'required|exists:exam_sessions,id',
            'token' => 'required'
        ]);

        try {

            /*
            |--------------------------------------------------------------------------
            | VALIDATE TOKEN
            |--------------------------------------------------------------------------
            */

            $tokenData = $this->tokenService
                ->verify($request->token);

            // 🔥 token harus sesuai exam
            if (
                $tokenData->exam_session_id !=
                $request->exam_session_id
            ) {
                return response()->json([
                    'error' => 'Token tidak sesuai'
                ], 403);
            }

            /*
            |--------------------------------------------------------------------------
            | START EXAM
            |--------------------------------------------------------------------------
            */

            $result = $this->examService->startExam(

                auth()->user(),

                $request->exam_session_id,

                $tokenData->room_id,

                $this->getDeviceId($request)
            );

            $attempt = $result['attempt'];

            $exam = $result['exam'];

            return response()->json([

                'status' => 'success',

                'attempt_id' => $attempt->id,

                'exam' => $exam,

                'room_id' => $attempt->room_id
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESUME CHECK
    |--------------------------------------------------------------------------
    */

    public function resume($examSessionId)
    {
        $attempt = ExamAttempt::where(
            'student_id',
            auth()->id()
        )
        ->where('exam_session_id', $examSessionId)
        ->latest()
        ->first();

        if (!$attempt) {
            return response()->json(null);
        }

        return response()->json([

            'attempt_id' => $attempt->id,

            'status' => $attempt->status,

            // 🔥 frontend wajib minta token lagi
            'require_token' => true
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RESUME WITH TOKEN
    |--------------------------------------------------------------------------
    */

    public function resumeWithToken(Request $request)
    {
        $request->validate([

            'exam_session_id' => 'required',

            'token' => 'required'
        ]);

        try {

            /*
            |--------------------------------------------------------------------------
            | VALIDATE TOKEN
            |--------------------------------------------------------------------------
            */

            $tokenData = $this->tokenService
                ->verify($request->token);

            if (
                $tokenData->exam_session_id !=
                $request->exam_session_id
            ) {
                return response()->json([
                    'error' => 'Token tidak sesuai'
                ], 403);
            }

            /*
            |--------------------------------------------------------------------------
            | RESUME
            |--------------------------------------------------------------------------
            */

            $attempt = $this->examService->resumeExam(

                auth()->user(),

                $request->exam_session_id,

                $this->getDeviceId($request)
            );

            if (!$attempt) {
                return response()->json([
                    'error' => 'Attempt tidak ditemukan'
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | ROOM VALIDATION
            |--------------------------------------------------------------------------
            */

            if (
                $attempt->room_id !=
                $tokenData->room_id
            ) {

                return response()->json([
                    'error' => 'Ruangan tidak sesuai'
                ], 403);
            }

            return response()->json([

                'status' => 'success',

                'attempt_id' => $attempt->id
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SAVE ANSWER
    |--------------------------------------------------------------------------
    */

    public function saveAnswer(Request $request)
    {
        $request->validate([

            'attempt_id' => 'required|exists:exam_attempts,id',

            'question_id' => 'required|exists:question_banks,id',

            'answer' => 'nullable'
        ]);

        try {

            $this->examService->saveAnswer(

                auth()->user(),

                $request->attempt_id,

                $request->question_id,

                $request->answer,

                $this->getDeviceId($request)
            );

            return response()->json([
                'status' => 'saved'
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SUBMIT
    |--------------------------------------------------------------------------
    */

    public function submit(Request $request)
    {
        $request->validate([
            'attempt_id' => 'required|exists:exam_attempts,id'
        ]);

        try {

            $attempt = $this->examService->submitExam(

                auth()->user(),

                $request->attempt_id,

                $this->getDeviceId($request)
            );

            return response()->json([

                'status' => 'submitted',

                'score' => $attempt->examSession->show_score
                    ? $attempt->score
                    : null
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TIMER
    |--------------------------------------------------------------------------
    */

    public function timer($attemptId)
    {
        try {

            $attempt = $this->getAttempt($attemptId);

            if ($attempt->status === 'submitted') {

                return response()->json([
                    'status' => 'finished'
                ]);
            }

            if (
                $this->examService
                    ->autoSubmitIfExpired($attempt)
            ) {

                return response()->json([
                    'status' => 'expired'
                ]);
            }

            return response()->json([

                'status' => 'running',

                'remaining_seconds' => $this->examService
                    ->getRemainingTime($attempt)
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HEARTBEAT
    |--------------------------------------------------------------------------
    */

    public function heartbeat(Request $request)
    {
        $attempt = $this->getAttempt(
            $request->attempt_id
        );

        if ($attempt->is_locked) {

            return response()->json([
                'error' => 'locked'
            ], 403);
        }

        if (
            !$attempt->last_activity ||
            now()->diffInSeconds(
                $attempt->last_activity
            ) > 5
        ) {

            $attempt->update([
                'last_activity' => now()
            ]);
        }

        return response()->json([
            'status' => 'ok'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VIOLATION
    |--------------------------------------------------------------------------
    */

    public function violation(Request $request)
    {
        $attempt = $this->getAttempt(
            $request->attempt_id
        );

        if ($attempt->submitted_at) {

            return response()->json([
                'status' => 'ignored'
            ]);
        }

        $attempt->increment(
            'violation_count'
        );

        $attempt->update([
            'is_locked' => true
        ]);

        // 🔥 logout paksa
        $request->user()
            ->tokens()
            ->delete();

        return response()->json([

            'status' => 'blocked',

            'message' => 'Anda keluar dari ujian'
        ], 403);
    }

    /*
    |--------------------------------------------------------------------------
    | CHECK WARNING
    |--------------------------------------------------------------------------
    */

    public function checkWarning(Request $request)
    {
        $attempt = $this->getAttempt(
            $request->attempt_id
        );

        if (!$attempt->warning_message) {

            return response()->json([
                'warning' => null
            ]);
        }

        $message = $attempt->warning_message;

        $attempt->update([
            'warning_message' => null
        ]);

        return response()->json([
            'warning' => $message
        ]);
    }
}