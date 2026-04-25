<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['name','capacity'];

    public function proctors()
    {
        return $this->hasMany(RoomProctor::class);
    }
}