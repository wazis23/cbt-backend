<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_proctors', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['user_id','exam_session_id']);
            $table->index('user_id');
            $table->index('room_id');
            $table->index('exam_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_proctors');
    }
};
