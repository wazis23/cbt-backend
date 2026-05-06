<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSession extends Model
{
    protected $fillable = [

        'course_id',
        'title',
        'duration',
        'start_time',
        'end_time',
        'type',
        'max_attempt',
        'score_rule',
        'show_score',
        'is_active',
        'scoring_mode',
        'max_score'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'max_score' => 'float'
    ];

    /*
    |--------------------------------------------------
    | RELATIONS
    |--------------------------------------------------
    */

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function proctors()
    {
        return $this->hasMany(RoomProctor::class);
    }

    // 🔥 RULE RANDOM
    public function rules()
    {
        return $this->hasMany(ExamRule::class, 'exam_session_id');
    }
}