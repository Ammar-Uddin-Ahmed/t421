<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LMS and platform, wave 2 part 2:
 * F-111 teacher ratings (moderated), F-112 academic years, grade programmes and progression, F-113 learning objectives
 * and prerequisites, F-114 missions with teams (digital only, time-boxed, no prizes), F-071 link from a child profile to
 * the child's learner account (set by staff only until counsel picks the parent-verification method).
 */
return new class extends Migration
{
    public function up(): void
    {
        // F-111: one rating per learner per thing they took part in. Comments are hidden until a moderator approves them.
        Schema::create('teacher_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject_type', 20);                 // live_session | assignment | expert_booking
            $table->unsignedBigInteger('subject_id');
            $table->unsignedTinyInteger('stars');               // 1..5
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | hidden
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamps();
            $table->unique(['learner_id', 'subject_type', 'subject_id']);
            $table->index(['teacher_id', 'status']);
        });

        // F-112: academic structure per institution.
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);                         // e.g. 2026-2027
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->unique(['institution_id', 'name']);
        });

        Schema::create('grade_programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_ar');
            $table->unsignedSmallInteger('sort')->default(0);  // order of progression: grade 1, grade 2, ...
            $table->timestamps();
        });

        Schema::table('cohorts', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->after('institution_id')->constrained()->nullOnDelete();
            $table->foreignId('grade_programme_id')->nullable()->after('academic_year_id')->constrained()->nullOnDelete();
        });

        // One decision per learner per academic year: promoted to the next programme, kept in the same one, or graduated.
        Schema::create('learner_progressions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_programme_id')->nullable()->constrained('grade_programmes')->nullOnDelete();
            $table->foreignId('to_programme_id')->nullable()->constrained('grade_programmes')->nullOnDelete();
            $table->string('decision', 20);                     // promoted | retained | graduated
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['academic_year_id', 'user_id']);
        });

        // F-113: objectives per lesson (course outcomes already exist) and prerequisites enforced on the server.
        Schema::table('lessons', function (Blueprint $table) {
            $table->json('objectives_en')->nullable();
            $table->json('objectives_ar')->nullable();
        });

        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('required_course_id')->constrained('courses')->cascadeOnDelete();
            $table->unique(['course_id', 'required_course_id']);
        });

        Schema::create('lesson_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('required_lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->unique(['lesson_id', 'required_lesson_id']);
        });

        // F-114: missions set by a teacher (for their classes) or a parent (for the family). Time-boxed and digital only.
        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained()->cascadeOnDelete();   // teacher mission
            $table->foreignId('guardian_id')->nullable()->constrained('users')->cascadeOnDelete(); // family mission
            $table->string('title');
            $table->string('mode', 20)->default('cooperative');  // cooperative | teams
            $table->string('metric', 20)->default('lessons');    // lessons | active_days
            $table->unsignedSmallInteger('goal');
            $table->string('season', 20)->nullable();            // optional label: ramadan | summer | ... (no content)
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamps();
        });

        Schema::create('mission_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40);
            $table->timestamps();
        });

        Schema::create('mission_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mission_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['mission_team_id', 'user_id']);
        });

        // F-071: the child's own learner account, when staff have linked it. Parents cannot set it themselves yet.
        Schema::table('child_profiles', function (Blueprint $table) {
            $table->foreignId('learner_id')->nullable()->unique()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('child_profiles', fn (Blueprint $table) => $table->dropConstrainedForeignId('learner_id'));
        Schema::dropIfExists('mission_team_members');
        Schema::dropIfExists('mission_teams');
        Schema::dropIfExists('missions');
        Schema::dropIfExists('lesson_prerequisites');
        Schema::dropIfExists('course_prerequisites');
        Schema::table('lessons', fn (Blueprint $table) => $table->dropColumn(['objectives_en', 'objectives_ar']));
        Schema::dropIfExists('learner_progressions');
        Schema::table('cohorts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grade_programme_id');
            $table->dropConstrainedForeignId('academic_year_id');
        });
        Schema::dropIfExists('grade_programmes');
        Schema::dropIfExists('academic_years');
    }
};
