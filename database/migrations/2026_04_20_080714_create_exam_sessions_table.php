<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->integer('duration'); // menit

            $table->timestamp('start_time');
            $table->timestamp('end_time');

            /*
            |--------------------------------------------------------------------------
            | CBT SETTINGS
            |--------------------------------------------------------------------------
            */

            // 🔥 berapa kali boleh ujian
            $table->integer('max_attempt')
                ->default(1);

            // 🔥 score tertinggi / terakhir
            $table->enum('score_rule', [
                'highest',
                'last'
            ])->default('highest');

            // 🔥 tampilkan score ke siswa
            $table->boolean('show_score')
                ->default(true);

            // 🔥 exam aktif / tidak
            $table->boolean('is_active')
                ->default(true);

            /*
            |--------------------------------------------------------------------------
            | SCORING SYSTEM
            |--------------------------------------------------------------------------
            |
            | auto   = nilai dibagi rata
            | manual = nilai tiap soal
            |
            */

            $table->enum('scoring_mode', [
                'auto',
                'manual'
            ])->default('auto');

            // 🔥 total nilai ujian
            $table->decimal(
                'max_score',
                8,
                2
            )->default(100);
            $table->timestamps();

            // 🔥 INDEX
            $table->index('course_id');
            $table->index('start_time');
            $table->index('end_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
