<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'name',
        'code',
        'class',
        'description',
        'is_active'
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATION
    |-------------------------------------------------------------------------- 
    */

    // 🔥 semua user dalam course (guru & siswa)
    public function users()
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['role','is_active','joined_at'])
            ->withTimestamps();
    }

    // 🔥 hanya siswa
    public function students()
    {
        return $this->users()->wherePivot('role', 'siswa');
    }

    // 🔥 hanya guru
    public function teachers()
    {
        return $this->users()->wherePivot('role', 'guru');
    }
}