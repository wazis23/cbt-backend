<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $fillable = [

        /*
        |--------------------------------------------------------------------------
        | RELATION
        |--------------------------------------------------------------------------
        */

        'student_id',
        'exam_session_id',

        // 🔥 NEW
        'room_id',

        /*
        |--------------------------------------------------------------------------
        | STATUS
        |--------------------------------------------------------------------------
        */

        'status',

        'started_at',
        'submitted_at',

        /*
        |--------------------------------------------------------------------------
        | CBT CONTROL
        |--------------------------------------------------------------------------
        */

        'violation_count',

        'is_locked',

        'last_activity',

        'score',

        /*
        |--------------------------------------------------------------------------
        | WARNING
        |--------------------------------------------------------------------------
        */

        'warning_message',
        'warning_at',

        /*
        |--------------------------------------------------------------------------
        | ANTI CHEAT
        |--------------------------------------------------------------------------
        */

        // 🔥 browser/device fingerprint
        'device_id'
    ];

    protected $casts = [

        /*
        |--------------------------------------------------------------------------
        | DATETIME
        |--------------------------------------------------------------------------
        */

        'started_at' => 'datetime',
        'submitted_at' => 'datetime',

        'last_activity' => 'datetime',

        'warning_at' => 'datetime',

        /*
        |--------------------------------------------------------------------------
        | BOOLEAN
        |--------------------------------------------------------------------------
        */

        'is_locked' => 'boolean'
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    // 🔥 siswa
    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    // 🔥 exam
    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }

    // 🔥 room
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // 🔥 jawaban siswa
    public function answers()
    {
        return $this->hasMany(
            Answer::class,
            'exam_attempt_id'
        );
    }

    // 🔥 soal generate per-attempt
    public function examQuestions()
    {
        return $this->hasMany(
            ExamQuestion::class,
            'exam_attempt_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER
    |--------------------------------------------------------------------------
    */

    // 🔥 online realtime
    public function isOnline()
    {
        if (!$this->last_activity) {
            return false;
        }

        return now()->diffInSeconds(
            $this->last_activity
        ) < 10;
    }

    // 🔥 submitted check
    public function isSubmitted()
    {
        return $this->status === 'submitted';
    }

    // 🔥 locked check
    public function isLocked()
    {
        return $this->is_locked;
    }
}