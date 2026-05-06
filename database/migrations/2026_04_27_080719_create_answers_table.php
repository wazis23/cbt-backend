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

            // 🔥 FIX DI SINI
            $table->foreignId('question_id')
                ->constrained('question_banks')
                ->cascadeOnDelete();

            $table->text('answer')->nullable();

            $table->timestamps();

            $table->unique(['exam_attempt_id','question_id']);

            // 🔥 INDEX
            $table->index(['exam_attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
    }
};
