<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');

            $table->string('role')->default('siswa');
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);

            // 🔥 TAMBAHAN
            $table->foreignId('class_id')->nullable()->constrained()->nullOnDelete();

            $table->rememberToken();
            $table->timestamps();

            // 🔥 INDEX
            $table->index('username');
            $table->index('role');
            $table->index('class_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};