<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wave 2 engagement (F-080 badges, F-082 family challenges, F-083 class competitions, F-086 mini-games).
 * Digital recognition only: no prizes, no points for games, no ranking of named children.
 */
return new class extends Migration
{
    public function up(): void
    {
        // One row per badge a learner has earned. Badges are never taken away.
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->timestamp('awarded_at');
            $table->unique(['user_id', 'code']);
        });

        // A parent's cooperative weekly goal: learning days for the whole family. No ranking against other families.
        Schema::create('family_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('goal_days');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
            $table->unique(['guardian_id', 'starts_on']);
        });

        // Teacher-run class competitions: aggregate scores per class, never per named learner.
        Schema::create('class_competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamps();
        });

        Schema::create('class_competition_cohort', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->unique(['class_competition_id', 'cohort_id']);
        });

        // Word-match game rounds. Practice only: they earn no points.
        Schema::create('game_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('correct');
            $table->unsignedTinyInteger('total');
            $table->timestamp('played_at');
            $table->index(['user_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_results');
        Schema::dropIfExists('class_competition_cohort');
        Schema::dropIfExists('class_competitions');
        Schema::dropIfExists('family_challenges');
        Schema::dropIfExists('user_badges');
    }
};
