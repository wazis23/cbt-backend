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
    | RELATIONS - CBT SYSTEM
    |--------------------------------------------------------------------------
    */

    // Guru → course yang dia ajar
    public function coursesTeaching()
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    // Siswa → enrollment
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    // Siswa → attempt ujian
    public function examAttempts()
    {
        return $this->hasMany(ExamAttempt::class, 'student_id');
    }

    /*
    |--------------------------------------------------------------------------
    | PROCTOR SYSTEM (IMPORTANT)
    |--------------------------------------------------------------------------
    */

    // assignment proktor (bukan role)
    public function proctorAssignments()
    {
        return $this->hasMany(RoomProctor::class);
    }

    // cek apakah user proktor di ujian tertentu
    public function isProctorInExam($examSessionId)
    {
        return $this->proctorAssignments()
            ->where('exam_session_id', $examSessionId)
            ->exists();
    }

    public function attempts()
    {
        return $this->hasMany(\App\Models\ExamAttempt::class, 'student_id');
    }

    public function class()
    {
        return $this->belongsTo(\App\Models\Classes::class);
    }
}