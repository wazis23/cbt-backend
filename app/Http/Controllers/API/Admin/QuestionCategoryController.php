<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\QuestionCategory;

class QuestionCategoryController extends Controller
{
    /*
    |--------------------------------------------------
    | LIST CATEGORY
    |--------------------------------------------------
    */
    public function index($courseId)
    {
        $user = auth()->user();

        $query = QuestionCategory::where('course_id', $courseId);

        // 🔥 guru hanya lihat miliknya
        if ($user->role !== 'admin') {
            $query->where('created_by', $user->id);
        }

        return response()->json($query->get());
    }

    /*
    |--------------------------------------------------
    | CREATE CATEGORY
    |--------------------------------------------------
    */
    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'name' => 'required'
        ]);

        $category = QuestionCategory::create([
            'course_id' => $request->course_id,
            'name' => $request->name,
            'created_by' => auth()->id()
        ]);

        return response()->json($category);
    }

    /*
    |--------------------------------------------------
    | DELETE
    |--------------------------------------------------
    */
    public function destroy($id)
    {
        $category = QuestionCategory::findOrFail($id);

        // 🔒 hanya owner atau admin
        if (auth()->user()->role !== 'admin' && $category->created_by !== auth()->id()) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $category->delete();

        return response()->json(['status' => 'deleted']);
    }
}