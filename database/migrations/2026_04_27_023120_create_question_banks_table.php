<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('question_banks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('question_categories')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();

            // 🔥 CORE
            $table->text('question');
            $table->string('type'); 
            /*
                mcq
                multiple
                true_false
                kprime
                matching
                fill_blank
                essay
            */

            // 🔥 FLEXIBLE DATA
            $table->json('options')->nullable(); 
            $table->json('correct_answer')->nullable();

            // 🔥 TAMBAHAN
            $table->text('explanation')->nullable();
            $table->integer('score')->default(1);
            $table->string('difficulty')->default('medium');
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // 🔥 INDEX
            $table->index(['course_id', 'category_id']);
            $table->index(['created_by']);
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_banks');
    }
};
