<?php

namespace App\Http\Controllers\API\Proctor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ExamAttempt;
use App\Models\RoomProctor;

class MonitoringController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LIST EXAM (PROKTOR)
    |--------------------------------------------------------------------------
    */
    public function myExams()
    {
        $data = RoomProctor::with([
            'examSession:id,title,start_time,end_time',
            'room:id,name'
        ])
        ->where('user_id', auth()->id())
        ->get();

        return response()->json($data);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PROKTOR / ADMIN
    |--------------------------------------------------------------------------
    */
    private function authorizeAccess($examSessionId)
    {
        $user = auth()->user();

        // 🔴 ADMIN BYPASS
        if ($user->role === 'admin') {
            return true;
        }

        // 🔒 PROKTOR VALIDASI
        $assigned = RoomProctor::where('user_id', $user->id)
            ->where('exam_session_id', $examSessionId)
            ->exists();

        if (!$assigned) {
            abort(403, 'Tidak punya akses ke ujian ini');
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | LIST PESERTA
    |--------------------------------------------------------------------------
    */
    public function participants($examSessionId)
    {
        $this->authorizeAccess($examSessionId);

        $attempts = ExamAttempt::with([
            'student:id,name,username'
        ])
        ->where('exam_session_id', $examSessionId)
        ->select(
            'id',
            'student_id',
            'status',
            'is_locked',
            'violation_count',
            'submitted_at',
            'last_activity'
        )
        ->get();

        $data = $attempts->map(function ($a) {
            return [
                'attempt_id' => $a->id,
                'name' => $a->student->name,
                'nis' => $a->student->username,
                'status' => $a->status,
                'locked' => $a->is_locked,
                'violation' => $a->violation_count,
                'submitted_at' => $a->submitted_at,

                // 🔥 realtime online/offline
                'is_online' => $a->last_activity
                    ? now()->diffInSeconds($a->last_activity) < 10
                    : false
            ];
        });

        return response()->json($data);
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL SISWA (FULL MONITOR)
    |--------------------------------------------------------------------------
    */
    public function detail($attemptId)
    {
        $attempt = ExamAttempt::with([
            'student:id,name,username',
            'answers.question:id,question',
            'examSession:id,title'
        ])->findOrFail($attemptId);

        return response()->json($attempt);
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS RINGKAS (REALTIME)
    |--------------------------------------------------------------------------
    */
    public function status($examSessionId)
    {
        $this->authorizeAccess($examSessionId);

        $attempts = \App\Models\ExamAttempt::with('student:id,name')
            ->where('exam_session_id', $examSessionId)
            ->select(
                'id',
                'student_id',
                'status',
                'is_locked',
                'score',
                'violation_count',
                'last_activity'
            )
            ->get();

        return response()->json(
            $attempts->map(function ($a) {
                return [
                    'id' => $a->id,
                    'student' => $a->student->name,
                    'status' => $a->status,
                    'locked' => $a->is_locked,
                    'score' => $a->score,
                    'violation' => $a->violation_count,
                    'is_online' => $a->last_activity
                        ? now()->diffInSeconds($a->last_activity) < 10
                        : false
                ];
            })
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN - SEMUA DATA
    |--------------------------------------------------------------------------
    */
    public function all()
    {
        $data = ExamAttempt::with([
            'student:id,name',
            'examSession:id,title'
        ])
        ->select(
            'id',
            'student_id',
            'exam_session_id',
            'status',
            'score',
            'violation_count',
            'is_locked'
        )
        ->get();

        return response()->json($data);
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN - GLOBAL STATUS
    |--------------------------------------------------------------------------
    */
    public function globalStatus()
    {
        $data = ExamAttempt::with([
            'student:id,name',
            'examSession:id,title'
        ])
        ->get()
        ->map(function ($a) {
            return [
                'student' => $a->student->name,
                'exam' => $a->examSession->title,
                'status' => $a->status,
                'score' => $a->score,
                'locked' => $a->is_locked,
                'violation' => $a->violation_count
            ];
        });

        return response()->json($data);
    }

    public function sendWarning(Request $request)
    {
        $request->validate([
            'attempt_id' => 'required|exists:exam_attempts,id',
            'message' => 'required|string'
        ]);

        $attempt = \App\Models\ExamAttempt::findOrFail($request->attempt_id);

        $attempt->update([
            'warning_message' => $request->message,
            'warning_at' => now()
        ]);

        return response()->json([
            'status' => 'sent'
        ]);
    }
}