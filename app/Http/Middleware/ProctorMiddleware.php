<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\RoomProctor;

class ProctorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // ambil exam_session_id dari request
        $examSessionId = $request->input('exam_session_id');

        if (!$examSessionId) {
            return response()->json([
                'error' => 'exam_session_id wajib dikirim'
            ], 400);
        }

        $isProctor = RoomProctor::where('user_id', $user->id)
            ->where('exam_session_id', $examSessionId)
            ->exists();

        if (!$isProctor) {
            return response()->json([
                'error' => 'Anda bukan proktor di ujian ini'
            ], 403);
        }

        return $next($request);
    }
}