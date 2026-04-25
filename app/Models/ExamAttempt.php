<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $fillable = [
        'student_id',
        'exam_session_id',
        'status',
        'started_at',
        'submitted_at',
        'violation_count',
        'is_locked',
        'last_activity',
        'score'
    ];

    public function student()
    {
        return $this->belongsTo(\App\Models\User::class, 'student_id');
    }

    public function examSession()
    {
        return $this->belongsTo(\App\Models\ExamSession::class);
    }

    public function answers()
    {
        return $this->hasMany(\App\Models\Answer::class, 'exam_attempt_id');
    }
}