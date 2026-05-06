<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class QuestionTemplateExport implements FromArray
{
    protected $type;

    public function __construct($type)
    {
        $this->type = $type;
    }

    public function array(): array
    {
        switch ($this->type) {

            // ================= MCQ =================
            case 'mcq':
                return [
                    ['question','option_a','option_b','option_c','option_d','correct','explanation'],
                    ['Ibukota Indonesia?','Jakarta','Bandung','Surabaya','Medan','A','Ibu kota Indonesia']
                ];

            // ================= MULTIPLE =================
            case 'multiple':
                return [
                    ['question','option_a','option_b','option_c','option_d','correct','explanation'],
                    ['Warna primer','Merah','Hijau','Biru','Kuning','A,C','Pilih lebih dari satu']
                ];

            // ================= TRUE FALSE =================
            case 'true_false':
                return [
                    ['question','correct'],
                    ['Bumi bulat','0']
                ];

            // ================= SHORT =================
            case 'short_answer':
                return [
                    ['question','correct'],
                    ['Ibukota Jepang?','Tokyo']
                ];

            // ================= ESSAY =================
            case 'essay':
                return [
                    ['question'],
                    ['Jelaskan kemerdekaan Indonesia']
                ];

            // ================= KPRIME =================
            case 'kprime':
                return [
                    ['question','statement_1','statement_2','statement_3','statement_4','correct'],
                    ['Pernyataan','A','B','C','D','true,false,true,false']
                ];

            // ================= FILL BLANK =================
            case 'fill_blank':
                return [
                    ['question','correct'],
                    ['Ibukota Indonesia adalah ___','Jakarta']
                ];

            // ================= MATCHING =================
            case 'matching':
                return [
                    ['left_1','right_1','left_2','right_2'],
                    ['1','satu','2','dua']
                ];

            // ================= DRAG DROP =================
            case 'drag_drop':
                return [
                    ['question','item_1','item_2','item_3','item_4'],
                    ['Urutkan','A','B','C','D']
                ];

            default:
                return [
                    ['question'],
                    ['Contoh soal']
                ];
        }
    }
}