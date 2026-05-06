<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Answer;
use App\Models\ExamQuestion;
use App\Models\QuestionBank;

class ExamService
{
    /*
    |--------------------------------------------------------------------------
    | START EXAM
    |--------------------------------------------------------------------------
    */

    public function startExam(
        $user,
        $examSessionId,
        $roomId,
        $deviceId = null
    ) {

        $exam = ExamSession::with('rules')
            ->findOrFail($examSessionId);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI EXAM
        |--------------------------------------------------------------------------
        */

        if (!$exam->is_active) {
            throw new \Exception('Ujian tidak aktif');
        }

        if (now()->lt($exam->start_time)) {
            throw new \Exception('Ujian belum dimulai');
        }

        if (now()->gt($exam->end_time)) {
            throw new \Exception('Ujian sudah berakhir');
        }

        /*
        |--------------------------------------------------------------------------
        | CEK ATTEMPT EXISTING
        |--------------------------------------------------------------------------
        */

        $existing = ExamAttempt::where('student_id', $user->id)
            ->where('exam_session_id', $examSessionId)
            ->latest()
            ->first();

        // 🔥 kalau sudah submitted → block
        if ($existing && $existing->status === 'submitted') {
            throw new \Exception('Ujian sudah selesai');
        }

        // 🔥 kalau sudah ada attempt → resume
        if ($existing) {

            // 🔒 validasi room
            if ($existing->room_id != $roomId) {
                throw new \Exception('Ruangan tidak sesuai');
            }

            // 🔒 validasi device
            if (
                $existing->device_id &&
                $deviceId &&
                $existing->device_id !== $deviceId
            ) {
                $existing->update([
                    'is_locked' => true
                ]);

                throw new \Exception(
                    'Perangkat berbeda terdeteksi'
                );
            }

            return [
                'exam' => $exam,
                'attempt' => $existing
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | MAX ATTEMPT
        |--------------------------------------------------------------------------
        */

        $attemptCount = ExamAttempt::where(
            'student_id',
            $user->id
        )
        ->where('exam_session_id', $examSessionId)
        ->count();

        if ($attemptCount >= $exam->max_attempt) {
            throw new \Exception(
                'Kesempatan ujian habis'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CREATE ATTEMPT
        |--------------------------------------------------------------------------
        */

        $attempt = ExamAttempt::create([

            'student_id' => $user->id,

            'exam_session_id' => $examSessionId,

            'room_id' => $roomId,

            'device_id' => $deviceId,

            'status' => 'on_progress',

            'started_at' => now(),

            'last_activity' => now()
        ]);

        /*
        |--------------------------------------------------------------------------
        | GENERATE QUESTIONS
        |--------------------------------------------------------------------------
        */

        $this->generateQuestions($attempt, $exam);

        return [
            'exam' => $exam,
            'attempt' => $attempt
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE QUESTIONS
    |--------------------------------------------------------------------------
    */

    private function generateQuestions($attempt, $exam)
    {
        foreach ($exam->rules as $rule) {

            /*
            |--------------------------------------------------------------------------
            | BASE QUERY
            |--------------------------------------------------------------------------
            */

            $query = QuestionBank::where(
                'category_id',
                $rule->category_id
            )
            ->where(
                'course_id',
                $exam->course_id
            );

            $questions = collect();

            /*
            |--------------------------------------------------------------------------
            | MODE : ALL
            |--------------------------------------------------------------------------
            */

            if ($rule->mode === 'all') {

                $questions = $query->get();
            }

            /*
            |--------------------------------------------------------------------------
            | MODE : RANDOM
            |--------------------------------------------------------------------------
            */

            elseif ($rule->mode === 'random') {

                $questions = $query
                    ->inRandomOrder()
                    ->limit($rule->total_questions)
                    ->get();
            }

            /*
            |--------------------------------------------------------------------------
            | MODE : SELECTED
            |--------------------------------------------------------------------------
            */

            elseif ($rule->mode === 'selected') {

                $selectedIds = $rule->selected_questions ?? [];

                $questions = $query
                    ->whereIn('id', $selectedIds)
                    ->get();
            }

            /*
            |--------------------------------------------------------------------------
            | INSERT TO EXAM QUESTION
            |--------------------------------------------------------------------------
            */

            foreach ($questions as $q) {

                ExamQuestion::create([

                    'exam_attempt_id' => $attempt->id,

                    'question_id' => $q->id
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SAVE ANSWER
    |--------------------------------------------------------------------------
    */

    public function saveAnswer(
        $user,
        $attemptId,
        $questionId,
        $answer,
        $deviceId = null
    ) {

        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', $user->id)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | VALIDASI
        |--------------------------------------------------------------------------
        */

        $this->validateAttemptAccess(
            $attempt,
            $deviceId
        );

        if ($this->autoSubmitIfExpired($attempt)) {
            throw new \Exception('Waktu habis');
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE ACTIVITY
        |--------------------------------------------------------------------------
        */

        $attempt->update([
            'last_activity' => now()
        ]);

        /*
        |--------------------------------------------------------------------------
        | SAVE ANSWER
        |--------------------------------------------------------------------------
        */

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
    | SUBMIT EXAM
    |--------------------------------------------------------------------------
    */

    public function submitExam(
        $user,
        $attemptId,
        $deviceId = null
    ) {

        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', $user->id)
            ->firstOrFail();

        $this->validateAttemptAccess(
            $attempt,
            $deviceId
        );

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
    | RESUME
    |--------------------------------------------------------------------------
    */

    public function resumeExam(
        $user,
        $examSessionId,
        $deviceId = null
    ) {

        $attempt = ExamAttempt::with([
            'examQuestions.question',
            'answers'
        ])
        ->where('student_id', $user->id)
        ->where('exam_session_id', $examSessionId)
        ->latest()
        ->first();

        if (!$attempt) {
            return null;
        }

        $this->validateAttemptAccess(
            $attempt,
            $deviceId
        );

        return $attempt;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE ATTEMPT
    |--------------------------------------------------------------------------
    */

    private function validateAttemptAccess(
        $attempt,
        $deviceId = null
    ) {

        if ($attempt->is_locked) {
            throw new \Exception(
                'Akun terkunci'
            );
        }

        if ($attempt->status === 'submitted') {
            throw new \Exception(
                'Ujian sudah selesai'
            );
        }

        // 🔒 device validation
        if (
            $attempt->device_id &&
            $deviceId &&
            $attempt->device_id !== $deviceId
        ) {

            $attempt->update([
                'is_locked' => true
            ]);

            throw new \Exception(
                'Perangkat berbeda terdeteksi'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TIMER
    |--------------------------------------------------------------------------
    */

    public function getRemainingTime($attempt)
    {
        $exam = $attempt->examSession;

        $personalEnd = \Carbon\Carbon::parse(
            $attempt->started_at
        )->addMinutes($exam->duration);

        $finalEnd = $personalEnd->lt($exam->end_time)
            ? $personalEnd
            : $exam->end_time;

        return max(
            0,
            now()->diffInSeconds($finalEnd, false)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AUTO SUBMIT
    |--------------------------------------------------------------------------
    */

    public function autoSubmitIfExpired($attempt)
    {
        $remaining = $this->getRemainingTime($attempt);

        if (
            $remaining <= 0 &&
            $attempt->status === 'on_progress'
        ) {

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
        $answers = Answer::with('question')
            ->where('exam_attempt_id', $attempt->id)
            ->get();

        $score = 0;

        foreach ($answers as $answer) {

            $question = $answer->question;

            if (!$question) {
                continue;
            }

            $userAnswer = $answer->answer;

            $correctAnswer = $question->correct_answer;

            $type = $question->type;

            $isCorrect = false;

            /*
            |--------------------------------------------------------------------------
            | MCQ / TRUE FALSE
            |--------------------------------------------------------------------------
            */

            if (
                in_array($type, [
                    'mcq',
                    'true_false'
                ])
            ) {

                $isCorrect =
                    $userAnswer == $correctAnswer;
            }

            /*
            |--------------------------------------------------------------------------
            | MULTIPLE
            |--------------------------------------------------------------------------
            */

            elseif ($type === 'multiple') {

                $user = is_array($userAnswer)
                    ? $userAnswer
                    : explode(',', $userAnswer);

                $correct = is_array($correctAnswer)
                    ? $correctAnswer
                    : explode(',', $correctAnswer);

                sort($user);
                sort($correct);

                $isCorrect = $user == $correct;
            }

            /*
            |--------------------------------------------------------------------------
            | SHORT ANSWER
            |--------------------------------------------------------------------------
            */

            elseif ($type === 'short_answer') {

                $user = strtolower(
                    trim($userAnswer)
                );

                $corrects = is_array($correctAnswer)
                    ? $correctAnswer
                    : explode(',', $correctAnswer);

                foreach ($corrects as $c) {

                    if (
                        $user === strtolower(trim($c))
                    ) {

                        $isCorrect = true;
                        break;
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | ESSAY
            |--------------------------------------------------------------------------
            */

            elseif ($type === 'essay') {

                // 🔥 manual grading
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | FILL BLANK
            |--------------------------------------------------------------------------
            */

            elseif ($type === 'fill_blank') {

                $isCorrect =
                    strtolower(trim($userAnswer))
                    ===
                    strtolower(trim($correctAnswer));
            }

            /*
            |--------------------------------------------------------------------------
            | DEFAULT
            |--------------------------------------------------------------------------
            */

            else {

                $isCorrect =
                    $userAnswer == $correctAnswer;
            }

            if ($isCorrect) {

            /*
            |--------------------------------------------------------------------------
            | AUTO DISTRIBUTE
            |--------------------------------------------------------------------------
            */

                if (
                    $attempt->examSession->scoring_mode
                    === 'auto'
                ) {

                    $totalQuestion =
                        $attempt->examQuestions()->count();

                    $perQuestion =
                        $attempt->examSession->max_score
                        / max($totalQuestion, 1);

                    $score += $perQuestion;
                }

                /*
                |--------------------------------------------------------------------------
                | MANUAL SCORE
                |--------------------------------------------------------------------------
                */

                else {

                    $score += $question->score ?? 1;
                }
            }
        }

        return $score;
    }
}