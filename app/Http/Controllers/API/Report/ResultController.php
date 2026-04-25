<?php

namespace App\Http\Controllers\API\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ResultExport;

class ResultController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LIST HASIL (OPTIMIZED)
    |--------------------------------------------------------------------------
    */
    public function index(Request $request, $examSessionId)
    {
        $user = auth()->user();

        $exam = ExamSession::with('course:id,teacher_id')
            ->findOrFail($examSessionId);

        // 🔒 VALIDASI GURU
        if ($user->role === 'guru' && $exam->course->teacher_id != $user->id) {
            return response()->json([
                'error' => 'Tidak punya akses'
            ], 403);
        }

        $query = ExamAttempt::with('student:id,name,username,class_id')
            ->select(
                'id',
                'student_id',
                'score',
                'submitted_at'
            )
            ->where('exam_session_id', $examSessionId)
            ->whereNotNull('score');

        /*
        |--------------------------------------------------------------------------
        | FILTER
        |--------------------------------------------------------------------------
        */

        if ($request->search) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->class_id) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | SORT (AMAN TANPA JOIN)
        |--------------------------------------------------------------------------
        */

        if ($request->sort_by === 'score') {
            $query->orderBy('score', $request->order ?? 'desc');
        } else {
            $query->orderBy('id', 'desc'); // default ringan
        }

        /*
        |--------------------------------------------------------------------------
        | PAGINATION (WAJIB)
        |--------------------------------------------------------------------------
        */

        $data = $query->paginate(100);

        /*
        |--------------------------------------------------------------------------
        | FORMAT
        |--------------------------------------------------------------------------
        */

        $result = $data->getCollection()->map(function ($item) {
            return [
                'name' => $item->student->name,
                'nis' => $item->student->username,
                'class_id' => $item->student->class_id,
                'score' => round($item->score),
                'submitted_at' => $item->submitted_at
            ];
        });

        return response()->json([
            'data' => $result,
            'pagination' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'total' => $data->total()
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT EXCEL (SUDAH AMAN)
    |--------------------------------------------------------------------------
    */
    public function export(Request $request, $examSessionId)
    {
        return Excel::download(
            new ResultExport($examSessionId, auth()->user(), $request),
            'hasil-ujian-'.now()->format('Ymd').'.xlsx'
        );
    }
}