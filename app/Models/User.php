<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /*
    |--------------------------------------------------------------------------
    | FILLABLE
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'must_change_password'
    ];

    /*
    |--------------------------------------------------------------------------
    | HIDDEN
    |--------------------------------------------------------------------------
    */

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASTS
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | ROLE CHECK
    |--------------------------------------------------------------------------
    */

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isGuru()
    {
        return $this->role === 'guru';
    }

    public function isSiswa()
    {
        return $this->role === 'siswa';
    }

    public function isKepsek()
    {
        return $this->role === 'kepsek';
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS - COURSE SYSTEM (UPDATED 🔥)
    |--------------------------------------------------------------------------
    */

    // 🔥 semua course (guru & siswa via pivot)
    public function courses()
    {
        return $this->belongsToMany(\App\Models\Course::class)
            ->withPivot(['role','is_active','joined_at'])
            ->withTimestamps();
    }

    // 🔥 course sebagai guru utama (teacher_id)
    public function coursesTeaching()
    {
        return $this->hasMany(\App\Models\Course::class, 'teacher_id');
    }

    /*
    |--------------------------------------------------------------------------
    | EXAM SYSTEM
    |--------------------------------------------------------------------------
    */

    public function examAttempts()
    {
        return $this->hasMany(\App\Models\ExamAttempt::class, 'student_id');
    }

    /*
    |--------------------------------------------------------------------------
    | PROCTOR SYSTEM
    |--------------------------------------------------------------------------
    */

    public function proctorAssignments()
    {
        return $this->hasMany(\App\Models\RoomProctor::class);
    }

    public function isProctorInExam($examSessionId)
    {
        return $this->proctorAssignments()
            ->where('exam_session_id', $examSessionId)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | CLASS (OPTIONAL)
    |--------------------------------------------------------------------------
    */

    public function schoolClass()
    {
        return $this->belongsTo(\App\Models\Classes::class, 'class_id');
    }
}