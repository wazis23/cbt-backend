<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
       Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();

            $table->enum('status', ['on_progress','submitted']);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();

            // 🔥 UNIQUE
            $table->unique(['student_id','exam_session_id']);

            // 🔥 CBT CONTROL
            $table->integer('violation_count')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->timestamp('last_activity')->nullable();
            $table->integer('score')->default(0);

            /*
            |--------------------------------------------------------------------------
            | 🔥 INDEX (WAJIB UNTUK PERFORMANCE)
            |--------------------------------------------------------------------------
            */

            $table->index('student_id');          // login, answer, submit
            $table->index('exam_session_id');     // monitoring, result
            $table->index('status');              // filter on_progress
            $table->index('last_activity'); 
            $table->string('warning_message')->nullable();
            $table->timestamp('warning_at')->nullable();     // realtime online check
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
