<?php

namespace App\Services;

use App\Models\RoomToken;
use Illuminate\Support\Str;
use Carbon\Carbon;

class TokenService
{
    /*
    |--------------------------------------------------------------------------
    | GENERATE TOKEN (PROKTOR)
    |--------------------------------------------------------------------------
    */
    public function generate($roomId, $examSessionId)
    {
        return RoomToken::create([
            'room_id' => $roomId,
            'exam_session_id' => $examSessionId,
            'token' => strtoupper(Str::random(6)),
            'expired_at' => Carbon::now()->addMinutes(10)
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY TOKEN (SISWA)
    |--------------------------------------------------------------------------
    */
    public function verify($token)
    {
        $data = RoomToken::where('token', $token)->latest()->first();

        if (!$data) {
            throw new \Exception('Token tidak valid');
        }

        if (now()->gt($data->expired_at)) {
            throw new \Exception('Token expired');
        }

        return $data;
    }
}