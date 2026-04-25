<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();

            $table->string('token');
            $table->timestamp('expired_at');

            $table->timestamps();

            // 🔥 INDEX
            $table->index('token');
            $table->index('expired_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_tokens');
    }
};