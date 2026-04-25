<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomToken extends Model
{
    protected $fillable = [
        'room_id',
        'exam_session_id',
        'token',
        'expired_at'
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }
}