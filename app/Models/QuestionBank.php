<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionBank extends Model
{
     protected $fillable = [
        'course_id',
        'category_id',
        'created_by',
        'question',
        'type',
        'options',
        'correct_answer',
        'explanation',
        'score',
        'difficulty',
        'is_active'
    ];

    protected $casts = [
        'options' => 'array',
        'correct_answer' => 'array',
    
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

   public function category()
    {
        return $this->belongsTo(\App\Models\QuestionCategory::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function answers()
    {
        return $this->hasMany(Answer::class, 'question_id');
    }
}