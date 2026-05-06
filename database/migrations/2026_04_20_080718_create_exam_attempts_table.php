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

            /*
            |--------------------------------------------------------------------------
            | RELATION
            |--------------------------------------------------------------------------
            */

            $table->foreignId('student_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('exam_session_id')
                ->constrained()
                ->cascadeOnDelete();

            // 🔥 ROOM TRACKING
            $table->foreignId('room_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
        

            /*
            |--------------------------------------------------------------------------
            | EXAM STATUS
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'on_progress',
                'submitted'
            ]);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | CBT CONTROL
            |--------------------------------------------------------------------------
            */

            $table->integer('violation_count')->default(0);

            $table->boolean('is_locked')->default(false);

            $table->timestamp('last_activity')->nullable();

            $table->integer('score')->default(0);

            /*
            |--------------------------------------------------------------------------
            | WARNING SYSTEM
            |--------------------------------------------------------------------------
            */

            $table->string('warning_message')->nullable();

            $table->timestamp('warning_at')->nullable();

            /*
            |--------------------------------------------------------------------------
            | ANTI CHEAT
            |--------------------------------------------------------------------------
            */

            // 🔥 device fingerprint / browser session
            $table->string('device_id')->nullable();

            /*
            |--------------------------------------------------------------------------
            | TIMESTAMP
            |--------------------------------------------------------------------------
            */

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | UNIQUE
            |--------------------------------------------------------------------------
            */

            // 🔥 1 siswa = 1 active attempt per exam
            $table->unique([
                'student_id',
                'exam_session_id'
            ]);

            /*
            |--------------------------------------------------------------------------
            | INDEX
            |--------------------------------------------------------------------------
            */

            $table->index('student_id');
            $table->index('exam_session_id');
            $table->index('room_id');

            $table->index('status');
            $table->index('last_activity');

            $table->index('is_locked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};