<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS basics (Wave 2): assignments and grading (F-070), exams and transcripts (F-073), certificates (F-074, table
 * already existed) and gender-specific groups (F-076).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->timestamp('due_at')->nullable();
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['cohort_id', 'is_published']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('submitted_at');
            $table->unsignedSmallInteger('score')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id']);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            // practice = the existing lesson quiz; exam = timed, limited attempts, counts for the certificate.
            $table->string('kind', 20)->default('practice')->after('lesson_id');
            $table->unsignedSmallInteger('time_limit_minutes')->nullable()->after('points_reward');
            $table->unsignedTinyInteger('max_attempts')->nullable()->after('time_limit_minutes');
        });

        // The server clock decides when an exam started and ends; the client is never trusted with it.
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('quiz_attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'quiz_id']);
        });

        Schema::table('cohorts', function (Blueprint $table) {
            $table->string('audience', 10)->default('mixed')->after('capacity'); // mixed | men | women
        });

        Schema::table('student_profiles', function (Blueprint $table) {
            // Asked only when a learner joins a men-only or women-only group; never shown to other learners.
            $table->string('gender', 10)->nullable()->after('arabic_level');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', fn (Blueprint $table) => $table->dropColumn('gender'));
        Schema::table('cohorts', fn (Blueprint $table) => $table->dropColumn('audience'));
        Schema::dropIfExists('exam_sessions');
        Schema::table('quizzes', fn (Blueprint $table) => $table->dropColumn(['kind', 'time_limit_minutes', 'max_attempts']));
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
    }
};
