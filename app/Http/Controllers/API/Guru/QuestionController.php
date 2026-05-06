<?php

namespace App\Http\Controllers\API\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Question;

class QuestionController extends Controller
{
    public function index($examSessionId)
    {
        return Question::where('exam_session_id', $examSessionId)->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'exam_session_id' => 'required',
            'question' => 'required',
            'options' => 'required',
            'correct_answer' => 'required'
        ]);

        return Question::create([
            'exam_session_id' => $request->exam_session_id,
            'question' => $request->question,
            'type' => 'mcq',
            'options' => json_encode($request->options),
            'correct_answer' => $request->correct_answer,
            'score' => 1
        ]);
    }
}