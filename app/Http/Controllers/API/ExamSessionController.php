<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

use App\Models\ExamSession;
use App\Models\ExamRule;

class ExamSessionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LIST EXAM BY COURSE
    |--------------------------------------------------------------------------
    */

    public function index($courseId)
    {

        return ExamSession::where(
            'course_id',
            $courseId
        )
        ->latest()
        ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        $courseId
    ) {

        $request->validate([

            'title' =>
                'required',

            'duration' =>
                'required|integer|min:1',

            'start_time' =>
                'required|date',

            'end_time' =>
                'required|date',

            'type' =>
                'required'
        ]);

        $exam = ExamSession::create([

            'course_id' =>
                $courseId,

            'title' =>
                $request->title,

            'duration' =>
                $request->duration,

            'start_time' =>
                $request->start_time,

            'end_time' =>
                $request->end_time,

            'type' =>
                $request->type,

            'max_attempt' =>
                $request->max_attempt ?? 1,

            'score_rule' =>
                $request->score_rule ?? 'highest',

            'show_score' =>
                $request->show_score ?? true,

            'is_active' =>
                $request->is_active ?? true
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $exam
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {

        return ExamSession::with([

            'rules.category',

            'proctors.room',

            'proctors.user'

        ])->findOrFail($id);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        $id
    ) {

        $exam = ExamSession::findOrFail($id);

        $exam->update($request->all());

        return response()->json([
            'status' => 'updated',
            'data' => $exam
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {

        $exam = ExamSession::findOrFail($id);

        $exam->delete();

        return response()->json([
            'status' => 'deleted'
        ]);
    }

        /*
    |--------------------------------------------------------------------------
    | SAVE RULES
    |--------------------------------------------------------------------------
    */

    public function saveRules(
        Request $request,
        $id
    ) {

        $exam = ExamSession::findOrFail($id);

        $request->validate([

            'rules' => 'required|array'
        ]);

        /*
        |--------------------------------------------------------------------------
        | DELETE OLD RULES
        |--------------------------------------------------------------------------
        */

        ExamRule::where(
            'exam_session_id',
            $exam->id
        )->delete();

        /*
        |--------------------------------------------------------------------------
        | INSERT NEW RULES
        |--------------------------------------------------------------------------
        */

        foreach ($request->rules as $rule) {

            ExamRule::create([

                'exam_session_id' =>
                    $exam->id,

                'category_id' =>
                    $rule['category_id'],

                'mode' =>
                    $rule['mode'],

                'total_questions' =>
                    $rule['total_questions']
                    ?? 0,

                'selected_questions' =>
                    $rule['selected_questions']
                    ?? null
            ]);
        }

        return response()->json([

            'status' => 'success'
        ]);
    }
    
}