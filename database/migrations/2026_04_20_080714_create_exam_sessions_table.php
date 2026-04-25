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

            // 🔥 FITUR BARU
            $table->integer('max_attempt')->default(1); // berapa kali boleh ujian
            $table->enum('score_rule', ['highest','last'])->default('highest');
            $table->boolean('show_score')->default(true); // tampilkan nilai atau tidak
            $table->boolean('is_active')->default(true);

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
