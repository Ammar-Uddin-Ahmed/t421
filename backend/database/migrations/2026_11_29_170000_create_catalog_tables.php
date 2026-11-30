<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalog: tracks -> courses -> modules -> lessons (+ materials), plus learner/tutor profiles.
 * Track A (pro) and Track B (quran) are rows in `tracks`; every course belongs to exactly one track.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();          // pro | quran
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('tagline_en')->nullable();
            $table->string('tagline_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('color', 7)->default('#0E5E6F');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('learner_type', 20)->default('general'); // professional | child | general
            $table->foreignId('preferred_track_id')->nullable()->constrained('tracks')->nullOnDelete();
            $table->string('arabic_level', 20)->default('beginner');
            $table->date('date_of_birth')->nullable();
            $table->string('guardian_name')->nullable();     // children
            $table->string('guardian_phone', 30)->nullable();
            $table->string('institute_name')->nullable();    // children enrolled via institutes
            $table->string('company_name')->nullable();      // professionals
            $table->string('job_title')->nullable();
            $table->string('vat_number', 20)->nullable();    // B2B buyers (invoice)
            $table->timestamps();
        });

        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline_en')->nullable();
            $table->string('headline_ar')->nullable();
            $table->text('bio_en')->nullable();
            $table->text('bio_ar')->nullable();
            $table->jsonb('specialties')->nullable();        // ["business","nahw","tajweed"]
            $table->jsonb('spoken_languages')->nullable();   // ["en","ar","ur"]
            $table->unsignedSmallInteger('years_experience')->default(0);
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('title_en');
            $table->string('title_ar');
            $table->string('summary_en', 500)->nullable();
            $table->string('summary_ar', 500)->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('level', 20)->default('beginner');   // beginner | intermediate | advanced
            $table->string('audience', 20)->default('adults');  // adults | kids | all
            $table->unsignedSmallInteger('duration_weeks')->default(8);
            $table->decimal('price', 10, 2);                    // excl. VAT
            $table->char('currency', 3)->default('SAR');
            $table->string('cover_image')->nullable();
            $table->jsonb('outcomes_en')->nullable();           // bullet list
            $table->jsonb('outcomes_ar')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_module_id')->constrained()->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->text('content_en')->nullable();
            $table->text('content_ar')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(15);
            $table->boolean('is_preview')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('course_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('type', 20)->default('pdf');          // pdf | link | video | audio
            $table->string('url')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_materials');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('course_modules');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('tutor_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('tracks');
    }
};
