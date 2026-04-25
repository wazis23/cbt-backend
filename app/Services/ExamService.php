<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Answer;

class ExamService
{
    /*
    |--------------------------------------------------------------------------
    | START EXAM
    |--------------------------------------------------------------------------
    */
    public function startExam($user, $examSessionId)
    {
        $exam = ExamSession::findOrFail($examSessionId);

        // 🔥 CEK AKTIF
        if (!$exam->is_active) {
            throw new \Exception('Ujian tidak aktif');
        }

        // 🔥 VALIDASI JADWAL
        if (now()->lt($exam->start_time)) {
            throw new \Exception('Ujian belum dimulai');
        }

        if (now()->gt($exam->end_time)) {
            throw new \Exception('Ujian sudah berakhir');
        }

        // 🔥 CEK JUMLAH ATTEMPT
        $attemptCount = ExamAttempt::where('student_id', $user->id)
            ->where('exam_session_id', $examSessionId)
            ->count();

        if ($attemptCount >= $exam->max_attempt) {
            throw new \Exception('Kesempatan ujian habis');
        }

        // 🔥 BUAT ATTEMPT BARU
        $attempt = ExamAttempt::create([
            'student_id' => $user->id,
            'exam_session_id' => $examSessionId,
            'status' => 'on_progress',
            'started_at' => now()
        ]);

        return [
            'exam' => $exam,
            'attempt' => $attempt
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SAVE ANSWER
    |--------------------------------------------------------------------------
    */
    public function saveAnswer($user, $attemptId, $questionId, $answer)
    {
        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', $user->id)
            ->firstOrFail();

        // 🔒 LOCK CHECK
        if ($attempt->is_locked) {
            throw new \Exception('Akun terkunci');
        }

        if ($attempt->status === 'submitted') {
            throw new \Exception('Ujian sudah selesai');
        }

        return Answer::updateOrCreate(
            [
                'exam_attempt_id' => $attemptId,
                'question_id' => $questionId
            ],
            [
                'answer' => $answer
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SUBMIT
    |--------------------------------------------------------------------------
    */
    public function submitExam($user, $attemptId)
    {
        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', $user->id)
            ->firstOrFail();

        // 🔒 LOCK CHECK
        if ($attempt->is_locked) {
            throw new \Exception('Akun terkunci');
        }

        if ($attempt->status === 'submitted') {
            throw new \Exception('Sudah disubmit');
        }

        $score = $this->calculateScore($attempt);

        $attempt->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'score' => $score
        ]);

        return $attempt;
    }

    /*
    |--------------------------------------------------------------------------
    | RESUME (MULTI ATTEMPT FIX)
    |--------------------------------------------------------------------------
    */
    public function resumeExam($user, $examSessionId)
    {
        return ExamAttempt::with('answers.question:id,correct_answer,score')
            ->where('student_id', $user->id)
            ->where('exam_session_id', $examSessionId)
            ->latest()
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | TIMER
    |--------------------------------------------------------------------------
    */
    public function getRemainingTime($attempt)
    {
        $duration = $attempt->examSession->duration;

        $endTime = \Carbon\Carbon::parse($attempt->started_at)
            ->addMinutes($duration);

        return max(0, now()->diffInSeconds($endTime, false));
    }

    /*
    |--------------------------------------------------------------------------
    | AUTO SUBMIT
    |--------------------------------------------------------------------------
    */
    public function autoSubmitIfExpired($attempt)
    {
        $remaining = $this->getRemainingTime($attempt);

        if ($remaining <= 0 && $attempt->status === 'on_progress') {

            $score = $this->calculateScore($attempt);

            $attempt->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'score' => $score
            ]);

            return true;
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | SCORING
    |--------------------------------------------------------------------------
    */
    public function calculateScore($attempt)
    {
        $answers = Answer::with('question:id,correct_answer,score')
            ->where('exam_attempt_id', $attempt->id)
            ->get();

        $score = 0;

        foreach ($answers as $answer) {

            if (!$answer->question) continue;

            if ($answer->answer == $answer->question->correct_answer) {
                $score += $answer->question->score ?? 1;
            }
        }

        return $score;
    }
}