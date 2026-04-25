<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TokenService;
use App\Models\ExamSession;
use App\Models\ExamAttempt;

class TokenController extends Controller
{
    protected $service;

    public function __construct(TokenService $service)
    {
        $this->service = $service;
    }

    /*
    |--------------------------------------------------------------------------
    | PROKTOR / ADMIN - GENERATE TOKEN
    |--------------------------------------------------------------------------
    */
    public function generate(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'exam_session_id' => 'required|exists:exam_sessions,id'
        ]);

        try {
            $exam = ExamSession::findOrFail($request->exam_session_id);

            // 🔥 hanya boleh generate saat ujian aktif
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

            $token = $this->service->generate(
                $request->room_id,
                $request->exam_session_id
            );

            return response()->json([
                'token' => $token->token,
                'expired_at' => $token->expired_at
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SISWA - VERIFY TOKEN
    |--------------------------------------------------------------------------
    */
    public function verify(Request $request)
    {
        $request->validate([
            'token' => 'required'
        ]);

        try {
            $data = $this->service->verify($request->token);

            $exam = ExamSession::findOrFail($data->exam_session_id);

            // 🔥 VALIDASI JADWAL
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
                'exam_session_id' => $data->exam_session_id,
                'room_id' => $data->room_id
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Token tidak valid'
            ], 400);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESET LOGIN SISWA (UNLOCK)
    |--------------------------------------------------------------------------
    */
    public function resetLogin(Request $request)
    {
        $request->validate([
            'attempt_id' => 'required|exists:exam_attempts,id'
        ]);

        try {
            $attempt = ExamAttempt::findOrFail($request->attempt_id);

            $attempt->update([
                'is_locked' => false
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