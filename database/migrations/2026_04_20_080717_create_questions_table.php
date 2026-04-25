<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->string('type');

            $table->json('options')->nullable();
            $table->text('correct_answer')->nullable();

            $table->integer('score')->default(1);

            $table->timestamps();

            // 🔥 INDEX
            $table->index('exam_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
