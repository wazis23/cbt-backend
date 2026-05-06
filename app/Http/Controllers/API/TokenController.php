<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\TokenService;

use App\Models\ExamSession;
use App\Models\ExamAttempt;
use App\Models\RoomProctor;
use App\Models\RoomToken;

class TokenController extends Controller
{
    protected $service;

    public function __construct(TokenService $service)
    {
        $this->service = $service;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE GENERATE ACCESS
    |--------------------------------------------------------------------------
    */

    private function validateGenerateAccess(
        $user,
        $exam,
        $roomId
    ) {

        // 🔥 ADMIN FULL ACCESS
        if ($user->role === 'admin') {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | GURU
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'guru') {

            // 🔥 hanya exam harian
            if ($exam->type !== 'harian') {

                throw new \Exception(
                    'Guru tidak boleh generate token exam ini'
                );
            }

            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | PROCTOR
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'proctor') {

            $assigned = RoomProctor::where(
                'user_id',
                $user->id
            )
            ->where('exam_session_id', $exam->id)
            ->where('room_id', $roomId)
            ->exists();

            if (!$assigned) {

                throw new \Exception(
                    'Tidak di-assign sebagai proktor'
                );
            }

            return true;
        }

        throw new \Exception('Tidak punya akses');
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE TOKEN
    |--------------------------------------------------------------------------
    */

    public function generate(Request $request)
    {
        $request->validate([

            'room_id' => 'required|exists:rooms,id',

            'exam_session_id' => 'required|exists:exam_sessions,id'
        ]);

        try {

            $user = auth()->user();

            $exam = ExamSession::findOrFail(
                $request->exam_session_id
            );

            /*
            |--------------------------------------------------------------------------
            | ACCESS VALIDATION
            |--------------------------------------------------------------------------
            */

            $this->validateGenerateAccess(
                $user,
                $exam,
                $request->room_id
            );

            /*
            |--------------------------------------------------------------------------
            | TIME VALIDATION
            |--------------------------------------------------------------------------
            */

            if (now()->lt($exam->start_time)) {

                return response()->json([
                    'error' => 'Ujian belum dimulai'
                ], 403);
            }

            if (now()->gt($exam->end_time)) {

                return response()->json([
                    'error' => 'Ujian sudah berakhir'
                ], 403);
            }

            /*
            |--------------------------------------------------------------------------
            | REMOVE OLD ACTIVE TOKEN
            |--------------------------------------------------------------------------
            */

            RoomToken::where(
                'exam_session_id',
                $request->exam_session_id
            )
            ->where('room_id', $request->room_id)
            ->delete();

            /*
            |--------------------------------------------------------------------------
            | GENERATE NEW TOKEN
            |--------------------------------------------------------------------------
            */

            $token = $this->service->generate(

                $request->room_id,

                $request->exam_session_id
            );

            return response()->json([

                'status' => 'success',

                'token' => $token->token,

                'expired_at' => $token->expired_at
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 403);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY TOKEN
    |--------------------------------------------------------------------------
    */

    public function verify(Request $request)
    {
        $request->validate([
            'token' => 'required'
        ]);

        try {

            $data = $this->service
                ->verify($request->token);

            $exam = ExamSession::findOrFail(
                $data->exam_session_id
            );

            /*
            |--------------------------------------------------------------------------
            | EXAM VALIDATION
            |--------------------------------------------------------------------------
            */

            if (!$exam->is_active) {

                return response()->json([
                    'error' => 'Ujian tidak aktif'
                ], 403);
            }

            if (now()->lt($exam->start_time)) {

                return response()->json([
                    'error' => 'Ujian belum dimulai'
                ], 403);
            }

            if (now()->gt($exam->end_time)) {

                return response()->json([
                    'error' => 'Ujian sudah berakhir'
                ], 403);
            }

            return response()->json([

                'status' => 'success',

                'exam_session_id' => $data->exam_session_id,

                'room_id' => $data->room_id,

                'expired_at' => $data->expired_at
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => 'Token tidak valid'
            ], 400);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESET LOGIN
    |--------------------------------------------------------------------------
    */

    public function resetLogin(Request $request)
    {
        $request->validate([
            'attempt_id' => 'required|exists:exam_attempts,id'
        ]);

        try {

            $attempt = ExamAttempt::findOrFail(
                $request->attempt_id
            );

            /*
            |--------------------------------------------------------------------------
            | RESET LOCK
            |--------------------------------------------------------------------------
            */

            $attempt->update([

                'is_locked' => false,

                // 🔥 reset violation optional
                'violation_count' => 0
            ]);

            return response()->json([

                'status' => 'success',

                'message' => 'Siswa berhasil dibuka kembali'
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => 'Gagal reset login'
            ], 400);
        }
    }
}