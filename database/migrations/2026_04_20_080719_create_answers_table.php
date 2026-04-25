<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
       Schema::create('answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();

            $table->text('answer')->nullable();

            $table->timestamps();

            // 🔥 prevent duplicate answer
            $table->unique(['exam_attempt_id','question_id']);

            /*
            |--------------------------------------------------------------------------
            | 🔥 INDEX (WAJIB)
            |--------------------------------------------------------------------------
            */

            $table->index('exam_attempt_id'); // resume, scoring
            $table->index('question_id');     // join ke question
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
    }
};
