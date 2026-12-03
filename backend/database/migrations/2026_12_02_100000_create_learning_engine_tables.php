<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Learning engine + gamification: Arabic accents (dialects), per-lesson quizzes, and a points ledger
 * with level/streak counters kept on the learner profile.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dialects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();               // msa | saudi-najdi | gulf | egyptian …
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('region_en')->nullable();
            $table->string('region_ar')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('dialect_id')->nullable()->after('track_id')->constrained('dialects')->nullOnDelete();
        });

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->foreignId('dialect_id')->nullable()->constrained('dialects')->nullOnDelete();
            $table->unsignedInteger('total_points')->default(0)->index();
            $table->unsignedSmallInteger('current_streak')->default(0);
            $table->unsignedSmallInteger('longest_streak')->default(0);
            $table->date('last_activity_on')->nullable();
            $table->boolean('show_on_leaderboard')->default(true);  // children can be hidden by a guardian
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->unsignedTinyInteger('pass_percent')->default(70);
            $table->unsignedSmallInteger('points_reward')->default(20);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->text('prompt_en');
            $table->text('prompt_ar');
            $table->jsonb('options');                           // [{"en": "...", "ar": "..."}, …]
            $table->unsignedTinyInteger('correct_index');
            $table->text('explanation_en')->nullable();
            $table->text('explanation_ar')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score_percent');
            $table->boolean('passed');
            $table->jsonb('answers');                           // {question_id: chosen_index}
            $table->timestamps();
            $table->index(['user_id', 'quiz_id']);
        });

        // Append-only ledger. The unique key makes each reward (per lesson / per quiz) one-time.
        Schema::create('point_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 40);                       // lesson_completed | quiz_passed
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->unsignedSmallInteger('points');
            $table->timestamp('created_at')->useCurrent()->index();
            $table->unique(['user_id', 'reason', 'subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_events');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dialect_id');
            $table->dropColumn(['total_points', 'current_streak', 'longest_streak', 'last_activity_on', 'show_on_leaderboard']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dialect_id');
        });

        Schema::dropIfExists('dialects');
    }
};
