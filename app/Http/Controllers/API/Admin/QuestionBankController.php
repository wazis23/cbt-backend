<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\QuestionBank;
use App\Models\QuestionCategory;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\QuestionBankImport;
use App\Exports\QuestionTemplateExport;

class QuestionBankController extends Controller
{
    /*
    |====================================
    | LIST QUESTION (ADVANCED)
    |====================================
    */
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = QuestionBank::with(['category', 'creator'])
            ->where('course_id', $request->course_id);

        // 🔥 guru hanya lihat miliknya
        if ($user->role !== 'admin') {
            $query->where('created_by', $user->id);
        }

        // 🔥 filter category
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // 🔥 filter type
        if ($request->type) {
            $query->where('type', $request->type);
        }

        // 🔥 search soal
        if ($request->search) {
            $query->where('question', 'like', '%' . $request->search . '%');
        }

        return response()->json(
            $query->latest()->paginate(10)
        );
    }

    /*
    |====================================
    | CREATE QUESTION
    |====================================
    */
    public function store(Request $r)
    {
        $r->validate([
            'course_id'   => 'required',
            'category_id' => 'required',
            'type'        => 'required',
            'question'    => 'required'
        ]);

        return QuestionBank::create([
            'course_id'      => $r->course_id,
            'category_id'    => $r->category_id,
            'created_by'     => auth()->id(),
            'question'       => $r->question,
            'type'           => $r->type,
            'options'        => $r->options,
            'correct_answer' => $r->correct_answer,
            'explanation'    => $r->explanation,
            'score'          => $r->score ?? 1,
            'difficulty'     => $r->difficulty ?? 'medium'
        ]);
    }

    /*
    |====================================
    | UPDATE QUESTION
    |====================================
    */
    public function update(Request $r, $id)
    {
        $question = QuestionBank::findOrFail($id);

        // 🔥 security
        if (auth()->user()->role !== 'admin' && $question->created_by !== auth()->id()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $question->update($r->all());

        return response()->json($question);
    }

    /*
    |====================================
    | DELETE QUESTION
    |====================================
    */
    public function destroy($id)
    {
        $question = QuestionBank::findOrFail($id);

        if (auth()->user()->role !== 'admin' && $question->created_by !== auth()->id()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $question->delete();

        return response()->json(['status' => 'deleted']);
    }

    /*
    |====================================
    | CATEGORY
    |====================================
    */
    public function categories($courseId)
    {
        return QuestionCategory::where('course_id', $courseId)->get();
    }

    public function storeCategory(Request $r, $courseId)
    {
        $r->validate([
            'name' => 'required'
        ]);

        return QuestionCategory::create([
            'course_id'  => $courseId,
            'name'       => $r->name,
            'created_by' => auth()->id()
        ]);
    }

    /*
    |====================================
    | PREVIEW IMPORT (🔥 SAFE MODE)
    |====================================
    */
    public function preview(Request $r)
    {
        $r->validate([
            'file'        => 'required|file|mimes:xlsx,csv',
            'course_id'   => 'required',
            'category_id' => 'required',
            'type'        => 'required'
        ]);

        $import = new QuestionBankImport(
            $r->course_id,
            $r->category_id,
            $r->type,
            true,
            auth()->id()
        );

        try {
            \Maatwebsite\Excel\Facades\Excel::import($import, $r->file('file'));
        } catch (\Throwable $e) {

            // 🔥 INI KUNCI DEBUG
            return response()->json([
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ], 500);
        }

        return response()->json([
            'data' => $import->getPreview(),
            'errors' => $import->getErrors()
        ]);
    }

    /*
    |====================================
    | IMPORT EXCEL (REAL INSERT)
    |====================================
    */
    public function import(Request $r)
    {
        $r->validate([
            'file'        => 'required|file|mimes:xlsx,csv',
            'course_id'   => 'required',
            'category_id' => 'required',
            'type'        => 'required'
        ]);

        $import = new QuestionBankImport(
            $r->course_id,
            $r->category_id,
            $r->type,
            false,              // 🔥 real import
            auth()->id()
        );

        try {
            Excel::import($import, $r->file('file'));
        } catch (\Throwable $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }

        return response()->json([
            'status' => 'done',
            'errors' => $import->getErrors()
        ]);
    }

    /*
    |====================================
    | DOWNLOAD TEMPLATE
    |====================================
    */
    public function template(Request $request)
    {
        $type = $request->type ?? 'mcq';

        // 🔥 prevent "headers already sent"
        if (ob_get_length()) {
            ob_end_clean();
        }

        return Excel::download(
            new QuestionTemplateExport($type),
            "template-{$type}.xlsx"
        );
    }
}