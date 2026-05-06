<?php

namespace App\Imports;

use App\Models\QuestionBank;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionBankImport implements ToCollection, WithHeadingRow
{
    protected $courseId;
    protected $categoryId;
    protected $type;
    protected $userId;

    protected $errors = [];
    protected $preview = [];
    protected $previewMode = false;

    public function __construct($courseId, $categoryId, $type, $previewMode = false, $userId = null)
    {
        $this->courseId = $courseId;
        $this->categoryId = $categoryId;
        $this->type = $type;
        $this->previewMode = $previewMode;
        $this->userId = $userId;
    }

    private function letterToIndex($val)
    {
        $map = ['A'=>0,'B'=>1,'C'=>2,'D'=>3,'E'=>4];
        return $map[strtoupper(trim($val))] ?? null;
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {

            $rowNumber = $index + 2;

            try {

                // ================= VALIDASI =================
                if (empty($row['question'])) {
                    throw new \Exception('Question wajib diisi');
                }

                switch ($this->type) {

                    case 'mcq':
                    case 'multiple':
                        if (
                            empty($row['option_1']) ||
                            empty($row['option_2']) ||
                            empty($row['option_3']) ||
                            empty($row['option_4'])
                        ) {
                            throw new \Exception('Option minimal 4');
                        }

                        if ($row['correct'] === null) {
                            throw new \Exception('Correct wajib diisi');
                        }

                        break;

                    case 'true_false':
                        if (!in_array($row['correct'], [0, 1, '0', '1'])) {
                            throw new \Exception('Correct harus 0 atau 1');
                        }
                        break;

                    case 'short_answer':
                        if (empty($row['correct'])) {
                            throw new \Exception('Jawaban wajib diisi');
                        }
                        break;

                    case 'fill_blank':
                        if (empty($row['correct'])) {
                            throw new \Exception('Jawaban kosong');
                        }
                        break;

                    case 'essay':
                        // tidak perlu validasi
                        break;
                }

                // ================= FORMAT DATA =================
                $options = null;
                if ($this->type === 'mcq') {
                $correct = $this->letterToIndex($row['correct']);
                }

                if ($this->type === 'multiple') {
                    $letters = explode(',', $row['correct']);
                    $correct = array_map(fn($l) => $this->letterToIndex($l), $letters);
                }

                if (in_array($this->type, ['mcq', 'multiple'])) {
                    $options = [
                        $row['option_a'],
                        $row['option_b'],
                        $row['option_c'],
                        $row['option_d'],
                    ];
                }

                // ================= PREVIEW MODE =================
                if ($this->previewMode) {

                    $this->preview[] = [
                        'row' => $rowNumber,
                        'question' => $row['question'],
                        'type' => $this->type,
                        'status' => 'ok'
                    ];

                } else {

                    // ================= INSERT =================
                    QuestionBank::create([
                        'course_id' => $this->courseId,
                        'category_id' => $this->categoryId,
                        'type' => $this->type,
                        'question' => $row['question'],
                        'options' => $options,
                        'correct_answer' => $correct,
                        'explanation' => $row['explanation'] ?? null,
                        'created_by' => $this->userId
                    ]);
                }

            } catch (\Exception $e) {

                $this->errors[] = [
                    'row' => $rowNumber,
                    'error' => $e->getMessage()
                ];

                // ================= PREVIEW ERROR =================
                if ($this->previewMode) {
                    $this->preview[] = [
                        'row' => $rowNumber,
                        'question' => $row['question'] ?? null,
                        'type' => $this->type,
                        'status' => 'error',
                        'message' => $e->getMessage()
                    ];
                }
            }
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getPreview()
    {
        return $this->preview;
    }
}