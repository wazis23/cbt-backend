<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomProctor extends Model
{
    protected $fillable = [
        'user_id',
        'room_id',
        'exam_session_id'
    ];

   public function examSession()
    {
        return $this->belongsTo(\App\Models\ExamSession::class);
    }

    public function room()
    {
        return $this->belongsTo(\App\Models\Room::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}