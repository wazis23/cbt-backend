<?php

namespace App\Http\Controllers\API\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ExamService;
use App\Models\ExamAttempt;

class ExamController extends Controller
{
    protected $examService;

    public function __construct(ExamService $examService)
    {
        $this->examService = $examService;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER - AMBIL ATTEMPT (AMAN & CEPAT)
    |--------------------------------------------------------------------------
    */
    private function getAttempt($attemptId)
    {
        return ExamAttempt::with('examSession:id,duration,show_score')
            ->where('id', $attemptId)
            ->where('student_id', auth()->id())
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | START EXAM
    |--------------------------------------------------------------------------
    */
    public function start(Request $request)
    {
        $request->validate([
            'exam_session_id' => 'required|exists:exam_sessions,id'
        ]);

        try {
            $result = $this->examService->startExam(
                auth()->user(),
                $request->exam_session_id
            );

            $attempt = $result['attempt'];
            $exam = $result['exam'];

            if ($attempt->is_locked) {
                return response()->json([
                    'error' => 'Akun dikunci, hubungi proktor'
                ], 403);
            }

            return response()->json([
                'status' => 'success',
                'attempt_id' => $attempt->id,
                'exam' => $exam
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
            'question_id' => 'required|exists:questions,id',
            'answer' => 'nullable'
        ]);

        try {
            $attempt = $this->getAttempt($request->attempt_id);

            if ($attempt->is_locked) {
                return response()->json(['error' => 'Akun terkunci'], 403);
            }

            if ($attempt->submitted_at) {
                return response()->json(['error' => 'Ujian sudah disubmit'], 400);
            }

            if ($this->examService->autoSubmitIfExpired($attempt)) {
                return response()->json(['error' => 'Waktu habis'], 403);
            }

            $this->examService->saveAnswer(
                auth()->user(),
                $request->attempt_id,
                $request->question_id,
                $request->answer
            );

            return response()->json(['status' => 'saved']);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 400);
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
            $attempt = $this->getAttempt($request->attempt_id);

            if ($attempt->is_locked) {
                return response()->json(['error' => 'Akun terkunci'], 403);
            }

            if ($attempt->submitted_at) {
                return response()->json(['error' => 'Sudah disubmit'], 400);
            }

            if ($this->examService->autoSubmitIfExpired($attempt)) {
                return response()->json([
                    'error' => 'Waktu habis, sudah auto submit'
                ], 403);
            }

            $attempt = $this->examService->submitExam(
                auth()->user(),
                $request->attempt_id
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
            ], 400);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESUME
    |--------------------------------------------------------------------------
    */
    public function resume($examSessionId)
    {
        $data = $this->examService->resumeExam(
            auth()->user(),
            $examSessionId
        );

        return response()->json($data);
    }

    /*
    |--------------------------------------------------------------------------
    | TIMER
    |--------------------------------------------------------------------------
    */
    public function timer($attemptId)
    {
        $attempt = $this->getAttempt($attemptId);

        if ($attempt->status === 'submitted') {
            return response()->json(['status' => 'finished']);
        }

        if ($this->examService->autoSubmitIfExpired($attempt)) {
            return response()->json([
                'status' => 'expired',
                'message' => 'Waktu habis'
            ]);
        }

        $remaining = $this->examService->getRemainingTime($attempt);

        return response()->json([
            'status' => 'running',
            'remaining_seconds' => $remaining
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HEARTBEAT (ANTI AFK)
    |--------------------------------------------------------------------------
    */
    public function heartbeat(Request $request)
    {
        $attempt = $this->getAttempt($request->attempt_id);

        if ($attempt->is_locked) {
            return response()->json(['error' => 'locked'], 403);
        }

        if ($attempt->submitted_at) {
            return response()->json(['error' => 'submitted'], 400);
        }

        if ($this->examService->autoSubmitIfExpired($attempt)) {
            return response()->json(['status' => 'expired'], 403);
        }

        // 🔥 update tiap 5 detik saja (hemat DB)
        if (!$attempt->last_activity || now()->diffInSeconds($attempt->last_activity) > 5) {
            $attempt->update([
                'last_activity' => now()
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    /*
    |--------------------------------------------------------------------------
    | VIOLATION (ANTI CHEAT)
    |--------------------------------------------------------------------------
    */
    public function violation(Request $request)
    {
        $attempt = $this->getAttempt($request->attempt_id);

        if ($attempt->submitted_at) {
            return response()->json(['status' => 'ignored']);
        }

        if ($attempt->is_locked) {
            return response()->json(['status' => 'already_locked']);
        }

        $attempt->increment('violation_count');

        // 🔥 LANGSUNG LOCK
        $attempt->update([
            'is_locked' => true
        ]);

        // 🔥 LOGOUT PAKSA
        $request->user()->tokens()->delete();

        return response()->json([
            'status' => 'blocked',
            'message' => 'Anda keluar dari ujian'
        ], 403);
    }

    public function checkWarning(Request $request)
    {
        $attempt = $this->getAttempt($request->attempt_id);

        if (!$attempt->warning_message) {
            return response()->json([
                'warning' => null
            ]);
        }

        $message = $attempt->warning_message;

        // 🔥 reset setelah diambil
        $attempt->update([
            'warning_message' => null
        ]);

        return response()->json([
            'warning' => $message
        ]);
    }
}