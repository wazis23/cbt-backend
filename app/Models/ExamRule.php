<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_session_id',
        'category_id',
        'mode',
        'total_questions',
        'selected_questions'
    ];

    protected $casts = [
        'selected_questions' => 'array'
    ];

    /*
    |--------------------------------------------------
    | RELATIONS
    |--------------------------------------------------
    */

    public function exam()
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function category()
    {
        return $this->belongsTo(QuestionCategory::class, 'category_id');
    }
}