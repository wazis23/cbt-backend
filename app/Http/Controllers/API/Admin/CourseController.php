<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;

class CourseController extends Controller
{
    public function index()
    {
        return Course::latest()->get();
    }

    public function store(Request $request)
    {
        try {

            $request->validate([
                'name' => 'required',
                'code' => 'required|unique:courses,code',
                'class' => 'required'
            ]);

            $course = Course::create([
                'name' => $request->name,
                'code' => strtoupper($request->code),
                'class' => $request->class,
                'description' => $request->description,
                'is_active' => true
            ]);

            return response()->json($course);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

   public function assignUser(Request $request, $id)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:guru,siswa'
        ]);

        $course = \App\Models\Course::findOrFail($id);

        $course->users()->syncWithoutDetaching([
            $request->user_id => [
                'role' => $request->role,
                'is_active' => true,
                'joined_at' => now()
            ]
        ]);

        return response()->json(['status' => 'assigned']);
    }

    public function removeUser(Request $request, $id)
    {
        $course = \App\Models\Course::findOrFail($id);

        $course->users()->detach($request->user_id);

        return response()->json(['status' => 'removed']);
    }

    public function listUsers()
    {
        return \App\Models\User::select('id','name','role')->get();
    }

    public function listCourses()
    {
        return \App\Models\Course::select('id','name')->get();
    }

    public function show($id)
    {
        return \App\Models\Course::findOrFail($id);
    }

    public function dashboard($id)
    {
        $course = \App\Models\Course::findOrFail($id);

        return response()->json([
            'students' => $course->students()->count(),
            'teachers' => $course->teachers()->count(),
            'exams' => \App\Models\ExamSession::where('course_id', $id)->count(),
            'questions' => \App\Models\Question::where('course_id', $id)->count(),
        ]);
    }
}
