<?php

namespace App\Services;

use App\Models\RoomToken;
use App\Models\ExamSession;

use Illuminate\Support\Str;

class TokenService
{
    /*
    |--------------------------------------------------------------------------
    | GET ACTIVE TOKEN
    |--------------------------------------------------------------------------
    */

    public function getActiveToken(
        $roomId,
        $examSessionId
    ) {

        $token = RoomToken::where(
            'room_id',
            $roomId
        )
        ->where(
            'exam_session_id',
            $examSessionId
        )
        ->where(
            'is_active',
            true
        )
        ->where(
            'expired_at',
            '>',
            now()
        )
        ->latest()
        ->first();

        /*
        |--------------------------------------------------------------------------
        | AUTO GENERATE IF NOT EXISTS
        |--------------------------------------------------------------------------
        */

        if (!$token) {

            $token = $this->generate(
                $roomId,
                $examSessionId
            );
        }

        return $token;
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE TOKEN
    |--------------------------------------------------------------------------
    */

    public function generate(
        $roomId,
        $examSessionId,
        $generatedBy = null
    ) {

        /*
        |--------------------------------------------------------------------------
        | DISABLE OLD TOKEN
        |--------------------------------------------------------------------------
        */

        RoomToken::where(
            'room_id',
            $roomId
        )
        ->where(
            'exam_session_id',
            $examSessionId
        )
        ->update([
            'is_active' => false
        ]);

        /*
        |--------------------------------------------------------------------------
        | CREATE NEW TOKEN
        |--------------------------------------------------------------------------
        */

        return RoomToken::create([

            'room_id' => $roomId,

            'exam_session_id' => $examSessionId,

            'token' => strtoupper(
                Str::random(6)
            ),

            'expired_at' => now()
                ->addMinutes(10),

            'generated_by' => $generatedBy,

            'is_active' => true
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY TOKEN
    |--------------------------------------------------------------------------
    */

    public function verify($token)
    {

        $data = RoomToken::with([

            'room:id,name',

            'examSession.course:id,name'

        ])
        ->where('token', $token)

        ->where('is_active', true)

        ->where('expired_at', '>', now())

        ->latest()

        ->first();

        if (!$data) {

            throw new \Exception(
                'Token tidak valid atau expired'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | EXAM CHECK
        |--------------------------------------------------------------------------
        */

        $exam = ExamSession::findOrFail(
            $data->exam_session_id
        );

        if (!$exam->is_active) {

            throw new \Exception(
                'Ujian tidak aktif'
            );
        }

        return [

            'room_id' =>
                $data->room_id,

            'room_name' =>
                $data->room->name ?? '-',

            'exam_session_id' =>
                $data->exam_session_id,

            'exam_title' =>
                $exam->title,

            'course_name' =>
                $data->examSession
                    ->course
                    ->name ?? '-',

            'duration' =>
                $exam->duration,

            'start_time' =>
                $exam->start_time,

            'end_time' =>
                $exam->end_time,

            'token' =>
                $data->token,

            'expired_at' =>
                $data->expired_at
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ROTATE TOKEN
    |--------------------------------------------------------------------------
    */

    public function rotateAllActiveExamTokens()
    {

        $exams = ExamSession::where(
            'is_active',
            true
        )
        ->where(
            'start_time',
            '<=',
            now()
        )
        ->where(
            'end_time',
            '>=',
            now()
        )
        ->get();

        foreach ($exams as $exam) {

            /*
            |--------------------------------------------------------------------------
            | AMBIL SEMUA ROOM YANG PUNYA PROKTOR
            |--------------------------------------------------------------------------
            */

            $rooms = \App\Models\RoomProctor::where(
                'exam_session_id',
                $exam->id
            )
            ->pluck('room_id')
            ->unique();

            foreach ($rooms as $roomId) {

                $this->generate(
                    $roomId,
                    $exam->id
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CLEANUP EXPIRED
    |--------------------------------------------------------------------------
    */

    public function cleanupExpired()
    {

        RoomToken::where(
            'expired_at',
            '<',
            now()
        )
        ->update([
            'is_active' => false
        ]);
    }
}