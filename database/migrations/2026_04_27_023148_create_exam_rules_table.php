<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_rules', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | RELATION
            |--------------------------------------------------------------------------
            */

            $table->foreignId('exam_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('question_categories')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | RULE MODE
            |--------------------------------------------------------------------------
            |
            | all
            | random
            | selected
            |
            */

            $table->enum('mode', [

                'all',

                'random',

                'selected'

            ])->default('all');

            /*
            |--------------------------------------------------------------------------
            | TOTAL QUESTION
            |--------------------------------------------------------------------------
            */

            $table->integer('total_questions')
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | SELECTED QUESTION IDS
            |--------------------------------------------------------------------------
            */

            $table->json('selected_questions')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | INDEX
            |--------------------------------------------------------------------------
            */

            $table->index([
                'exam_session_id',
                'category_id'
            ]);

            $table->index('mode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_rules');
    }
};