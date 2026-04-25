<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use App\Models\ExamSession;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ResultExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithHeadings
{
    protected $examSessionId;
    protected $user;
    protected $request;

    public function __construct($examSessionId, $user, $request)
    {
        $this->examSessionId = $examSessionId;
        $this->user = $user;
        $this->request = $request;
    }

    public function collection()
    {
        $exam = ExamSession::with('course')->findOrFail($this->examSessionId);

        // 🔒 VALIDASI GURU
        if ($this->user->role === 'guru') {
            if ($exam->course->teacher_id != $this->user->id) {
                abort(403, 'Tidak punya akses');
            }
        }

        $query = ExamAttempt::with('student')
            ->where('exam_session_id', $this->examSessionId)
            ->whereNotNull('score');

        // 🔍 FILTER SEARCH
        if ($this->request->search) {
            $query->whereHas('student', function ($q) {
                $q->where('name', 'like', '%' . $this->request->search . '%');
            });
        }

        // 🎓 FILTER CLASS
        if ($this->request->class_id) {
            $query->whereHas('student', function ($q) {
                $q->where('class_id', $this->request->class_id);
            });
        }

        return $query->get()->map(function ($item) {
            return [
                'Nama' => $item->student->name,
                'NIS' => $item->student->username,
                'Kelas' => $item->student->class_id,
                'Nilai' => round($item->score),
                'Waktu Submit' => $item->submitted_at,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Nama',
            'NIS',
            'Kelas',
            'Nilai',
            'Waktu Submit'
        ];
    }
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}