<?php

namespace App\Http\Controllers\API\Proctor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\ExamAttempt;
use App\Models\RoomProctor;
use App\Models\ExamSession;

class MonitoringController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | MY EXAMS
    |--------------------------------------------------------------------------
    */

    public function myExams()
    {
        $user = auth()->user();

        /*
        |--------------------------------------------------------------------------
        | ADMIN
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'admin') {

            return response()->json(

                ExamSession::select(
                    'id',
                    'title',
                    'start_time',
                    'end_time',
                    'course_id'
                )
                ->latest()
                ->get()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PROCTOR
        |--------------------------------------------------------------------------
        */

        $data = RoomProctor::with([

            'examSession:id,title,start_time,end_time',

            'room:id,name'
        ])
        ->where('user_id', $user->id)
        ->get();

        return response()->json($data);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESS VALIDATION
    |--------------------------------------------------------------------------
    */

    private function authorizeAccess($examSessionId)
    {
        $user = auth()->user();

        $exam = ExamSession::findOrFail(
            $examSessionId
        );

        /*
        |--------------------------------------------------------------------------
        | ADMIN
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'admin') {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | GURU
        |--------------------------------------------------------------------------
        */

        if (
            $user->role === 'guru' &&
            $exam->type === 'harian'
        ) {

            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | PROCTOR
        |--------------------------------------------------------------------------
        */

        $assigned = RoomProctor::where(
            'user_id',
            $user->id
        )
        ->where(
            'exam_session_id',
            $examSessionId
        )
        ->exists();

        if (!$assigned) {

            abort(
                403,
                'Tidak punya akses'
            );
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | PARTICIPANTS
    |--------------------------------------------------------------------------
    */

    public function participants($examSessionId)
    {
        $this->authorizeAccess(
            $examSessionId
        );

        $attempts = ExamAttempt::with([

            'student:id,name,username,classroom',

            'examSession:id,title'
        ])
        ->where(
            'exam_session_id',
            $examSessionId
        )
        ->select(

            'id',

            'student_id',

            'exam_session_id',

            'status',

            'score',

            'room_id',

            'is_locked',

            'violation_count',

            'started_at',

            'submitted_at',

            'last_activity'
        )
        ->latest()
        ->get();

        return response()->json(

            $attempts->map(function ($a) {

                $isOnline = $a->last_activity
                    ? now()->diffInSeconds(
                        $a->last_activity
                    ) < 15
                    : false;

                return [

                    'attempt_id' => $a->id,

                    'student_id' => $a->student_id,

                    'name' => $a->student->name,

                    'nis' => $a->student->username,

                    'classroom' => $a->student->classroom,

                    'exam' => $a->examSession->title,

                    'room_id' => $a->room_id,

                    'status' => $a->status,

                    'score' => $a->score,

                    'locked' => $a->is_locked,

                    'violation' => $a->violation_count,

                    'started_at' => $a->started_at,

                    'submitted_at' => $a->submitted_at,

                    'is_online' => $isOnline,

                    /*
                    |--------------------------------------------------------------------------
                    | SUSPICIOUS
                    |--------------------------------------------------------------------------
                    */

                    'suspicious' => (

                        !$isOnline &&

                        $a->status === 'on_progress'

                    )
                ];
            })
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL
    |--------------------------------------------------------------------------
    */

    public function detail($attemptId)
    {
        $attempt = ExamAttempt::with([

            'student:id,name,username,classroom',

            'answers.question:id,question,type',

            'examSession:id,title'
        ])
        ->findOrFail($attemptId);

        return response()->json($attempt);
    }

    /*
    |--------------------------------------------------------------------------
    | REALTIME STATUS
    |--------------------------------------------------------------------------
    */

    public function status($examSessionId)
    {
        $this->authorizeAccess(
            $examSessionId
        );

        $attempts = ExamAttempt::with([
            'student:id,name'
        ])
        ->where(
            'exam_session_id',
            $examSessionId
        )
        ->get();

        return response()->json(

            $attempts->map(function ($a) {

                $isOnline = $a->last_activity
                    ? now()->diffInSeconds(
                        $a->last_activity
                    ) < 15
                    : false;

                return [

                    'id' => $a->id,

                    'student' => $a->student->name,

                    'status' => $a->status,

                    'score' => $a->score,

                    'locked' => $a->is_locked,

                    'violation' => $a->violation_count,

                    'is_online' => $isOnline,

                    'suspicious' => (
                        !$isOnline &&
                        $a->status === 'on_progress'
                    )
                ];
            })
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN ALL
    |--------------------------------------------------------------------------
    */

    public function all()
    {
        return response()->json(

            ExamAttempt::with([

                'student:id,name',

                'examSession:id,title'
            ])
            ->latest()
            ->get()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GLOBAL STATUS
    |--------------------------------------------------------------------------
    */

    public function globalStatus()
    {
        $data = ExamAttempt::with([

            'student:id,name',

            'examSession:id,title'
        ])
        ->latest()
        ->get();

        return response()->json(

            $data->map(function ($a) {

                return [

                    'student' => $a->student->name,

                    'exam' => $a->examSession->title,

                    'status' => $a->status,

                    'score' => $a->score,

                    'locked' => $a->is_locked,

                    'violation' => $a->violation_count
                ];
            })
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SEND WARNING
    |--------------------------------------------------------------------------
    */

    public function sendWarning(Request $request)
    {
        $request->validate([

            'attempt_id' => 'required|exists:exam_attempts,id',

            'message' => 'required|string'
        ]);

        $attempt = ExamAttempt::findOrFail(
            $request->attempt_id
        );

        $attempt->update([

            'warning_message' => $request->message,

            'warning_at' => now()
        ]);

        return response()->json([
            'status' => 'sent'
        ]);
    }
}