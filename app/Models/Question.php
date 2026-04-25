<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'exam_session_id',
        'question',
        'type',
        'options',
        'correct_answer',
        'score'
    ];

    protected $casts = [
        'options' => 'array'
    ];

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }
}