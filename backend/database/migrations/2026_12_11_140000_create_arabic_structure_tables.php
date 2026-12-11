<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Arabic structure: CEFR level per course (F-035) and the placement test (F-034). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('cefr_level', 2)->nullable()->index();   // A1..C2; null = not mapped yet
        });

        // Questions are written and reviewed by staff; only published ones are asked.
        Schema::create('placement_questions', function (Blueprint $table) {
            $table->id();
            $table->string('cefr_level', 2)->index();
            $table->text('prompt_en');
            $table->text('prompt_ar');
            $table->json('options');            // [{en, ar}, ...]
            $table->unsignedTinyInteger('correct_index');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('placement_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('correct');
            $table->unsignedSmallInteger('total');
            $table->string('recommended_level', 2);
            $table->json('per_level');          // {A1: {correct, total}, ...}
            $table->timestamp('taken_at');
            $table->index(['user_id', 'taken_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placement_results');
        Schema::dropIfExists('placement_questions');
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['cefr_level']);
            $table->dropColumn('cefr_level');
        });
    }
};
